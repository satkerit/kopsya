<?php

declare(strict_types=1);

namespace App\Domain\Closing;

use App\Domain\Accounting\Dto\JournalEntry;
use App\Domain\Accounting\Dto\JournalLine;
use App\Domain\Accounting\JournalEngineService;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Closing\Dto\ProfitDistributionResult;
use App\Domain\Closing\Enums\AccountingPeriodStatus;
use App\Domain\Closing\Models\AccountingPeriod;
use App\Domain\Parameter\ParameterService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Calculate and distribute monthly profit to Mudharabah saving accounts.
 *
 * Rules (AGENTS.md §3.B.5, docs/06 TASK-601):
 * - Cash basis revenue only
 * - Average Daily Balance (ADB) from saving_daily_balances
 * - Nisbah per account (member vs coop split)
 * - PPh Final 10% if profit > sharia.pph_saving_threshold (default 240000)
 * - Idempotent: running multiple times does not duplicate journals
 * - Period lock: validates accounting_periods status = OPEN
 */
final class ProfitDistributionService
{
    public function __construct(
        private readonly JournalEngineService $journalEngine,
        private readonly ParameterService $parameters,
    ) {}

    /**
     * Distribute profit for a given month to all Mudharabah accounts in a branch.
     *
     * @param  int  $year  Year (e.g., 2026)
     * @param  int  $month  Month (1-12)
     * @param  int  $branchId  Branch ID
     * @param  int  $supervisorUserId  User ID performing distribution (must have approval rights)
     * @return ProfitDistributionResult Summary of distribution
     *
     * @throws RuntimeException if period is locked, already distributed, or calculation fails
     */
    public function distributeMonthlyProfit(
        int $year,
        int $month,
        int $branchId,
        int $supervisorUserId
    ): ProfitDistributionResult {
        $yyyymm = sprintf('%04d%02d', $year, $month);
        $lastDayOfMonth = date('Y-m-d', strtotime("$year-$month-01 +1 month -1 day"));

        // Idempotency check: prevent duplicate distribution
        $refType = 'PROFIT_DIST';
        $refId = (int) ($branchId.$yyyymm);

        $existing = DB::table('journal_headers')
            ->where('reference_type', $refType)
            ->where('reference_id', $refId)
            ->where('branch_id', $branchId)
            ->exists();

        if ($existing) {
            // Already distributed, return skipped result
            $summary = $this->getDistributionSummary($branchId, $yyyymm);

            return new ProfitDistributionResult($summary['gross'], $summary['tax'], $summary['net'], true);
        }

        // Validate period is open
        $this->assertPeriodOpen($branchId, $lastDayOfMonth);

        return DB::transaction(function () use ($year, $month, $branchId, $supervisorUserId, $yyyymm, $lastDayOfMonth, $refType, $refId) {
            // Step 1: Calculate revenue pool for the month (cash basis)
            $revenuePool = $this->calculateRevenuePool($branchId, $year, $month);

            if (Money::cmp($revenuePool, '0.00') <= 0) {
                // No revenue to distribute
                return new ProfitDistributionResult('0.00', '0.00', '0.00', false);
            }

            // Step 2: Get eligible Mudharabah accounts with ADB for the month
            $accounts = $this->getEligibleAccounts($branchId, $year, $month);

            if (count($accounts) === 0) {
                // No eligible accounts
                return new ProfitDistributionResult('0.00', '0.00', '0.00', false);
            }

            // Step 3: Calculate total weighted ADB (sum of ADB * nisbah_member)
            $totalWeightedAdb = '0.00';
            foreach ($accounts as $account) {
                $weighted = Money::mul($account->adb, Money::div($account->nisbah_member, '100'));
                $totalWeightedAdb = Money::add($totalWeightedAdb, $weighted);
            }

            if (Money::cmp($totalWeightedAdb, '0.00') <= 0) {
                return new ProfitDistributionResult('0.00', '0.00', '0.00', false);
            }

            // Step 4: Distribute proportionally to each account
            $distributions = [];
            $totalGross = '0.00';
            $totalTax = '0.00';
            $totalNet = '0.00';

            foreach ($accounts as $account) {
                $distribution = $this->calculateAccountDistribution(
                    $account,
                    $revenuePool,
                    $totalWeightedAdb,
                    $branchId
                );

                if (Money::cmp($distribution['gross'], '0.00') > 0) {
                    $distributions[] = $distribution;
                    $totalGross = Money::add($totalGross, $distribution['gross']);
                    $totalTax = Money::add($totalTax, $distribution['tax']);
                    $totalNet = Money::add($totalNet, $distribution['net']);
                }
            }

            // Step 5: Post consolidated journal
            $this->postDistributionJournal(
                $branchId,
                $lastDayOfMonth,
                $refType,
                $refId,
                $yyyymm,
                $distributions,
                $totalGross,
                $totalTax,
                $totalNet,
                $supervisorUserId
            );

            // Step 6: Update saving account balances
            foreach ($distributions as $distribution) {
                DB::table('saving_accounts')
                    ->where('id', $distribution['account_id'])
                    ->increment('balance', $distribution['net']);
            }

            return new ProfitDistributionResult($totalGross, $totalTax, $totalNet, false);
        });
    }

    /**
     * Calculate cash basis revenue pool for the month.
     *
     * Method depends on sharia.profit_dist_method parameter:
     * - REVENUE_SHARING: Use all operational revenue (5-10-*)
     * - PROFIT_SHARING: Use net profit (revenue - expenses)
     */
    private function calculateRevenuePool(int $branchId, int $year, int $month): string
    {
        $method = $this->parameters->get('sharia.profit_dist_method', $branchId, 'REVENUE_SHARING');

        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-d', strtotime("$startDate +1 month -1 day"));

        // Get revenue from operational revenue accounts (5-10-*)
        // Exclude 5-20-01-00 (Hak Pihak Ketiga) as it's contra-revenue
        $revenueCoaIds = DB::table('coa_accounts')
            ->where('code', 'LIKE', '5-10-%')
            ->where('is_header', false)
            ->pluck('id');

        $revenue = DB::table('journal_details')
            ->whereIn('coa_id', $revenueCoaIds)
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->whereIn('transaction_date', function ($query) use ($branchId): void {
                $query->select('transaction_date')
                    ->from('journal_headers')
                    ->whereColumn('journal_headers.id', 'journal_details.journal_header_id')
                    ->where('journal_headers.branch_id', $branchId);
            })
            ->selectRaw('SUM(CAST(credit AS NUMERIC(18,2))) - SUM(CAST(debit AS NUMERIC(18,2))) as net_revenue')
            ->value('net_revenue');

        $revenuePool = Money::add((string) ($revenue ?? '0'), '0');

        if ($method === 'PROFIT_SHARING') {
            // Deduct operational expenses (6-*)
            $expenseCoaIds = DB::table('coa_accounts')
                ->where('code', 'LIKE', '6-%')
                ->where('is_header', false)
                ->pluck('id');

            $expenses = DB::table('journal_details')
                ->whereIn('coa_id', $expenseCoaIds)
                ->whereBetween('transaction_date', [$startDate, $endDate])
                ->whereIn('transaction_date', function ($query) use ($branchId): void {
                    $query->select('transaction_date')
                        ->from('journal_headers')
                        ->whereColumn('journal_headers.id', 'journal_details.journal_header_id')
                        ->where('journal_headers.branch_id', $branchId);
                })
                ->selectRaw('SUM(CAST(debit AS NUMERIC(18,2))) - SUM(CAST(credit AS NUMERIC(18,2))) as net_expense')
                ->value('net_expense');

            $revenuePool = Money::sub($revenuePool, Money::add((string) ($expenses ?? '0'), '0'));
        }

        // Revenue pool cannot be negative
        return Money::cmp($revenuePool, '0.00') > 0 ? $revenuePool : '0.00';
    }

    /**
     * Get eligible Mudharabah accounts with Average Daily Balance for the month.
     *
     * @return array<int, object{account_id: int, product_id: int, adb: string, nisbah_member: string, nisbah_coop: string, liability_coa_id: int}>
     */
    private function getEligibleAccounts(int $branchId, int $year, int $month): array
    {
        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-d', strtotime("$startDate +1 month -1 day"));

        // Query ADB from saving_daily_balances with Mudharabah products only
        $results = DB::table('saving_daily_balances as sdb')
            ->join('saving_accounts as sa', 'sdb.saving_account_id', '=', 'sa.id')
            ->join('saving_products as sp', 'sa.saving_product_id', '=', 'sp.id')
            ->where('sdb.branch_id', $branchId)
            ->whereBetween('sdb.balance_date', [$startDate, $endDate])
            ->whereIn('sp.akad_type', ['MUDHARABAH_MUTLAQAH', 'MUDHARABAH_MUQAYYADAH'])
            ->where('sa.status', 'ACTIVE')
            ->groupBy('sdb.saving_account_id', 'sdb.product_id', 'sdb.nisbah_member', 'sdb.nisbah_coop', 'sp.liability_coa_id')
            ->selectRaw('
                sdb.saving_account_id as account_id,
                sdb.product_id,
                AVG(sdb.eod_balance) as adb,
                sdb.nisbah_member,
                sdb.nisbah_coop,
                sp.liability_coa_id
            ')
            ->get();

        return $results->map(function ($row) {
            return (object) [
                'account_id' => (int) $row->account_id,
                'product_id' => (int) $row->product_id,
                'adb' => Money::add((string) $row->adb, '0'),
                'nisbah_member' => Money::add((string) $row->nisbah_member, '0'),
                'nisbah_coop' => Money::add((string) $row->nisbah_coop, '0'),
                'liability_coa_id' => (int) $row->liability_coa_id,
            ];
        })->all();
    }

    /**
     * Calculate profit distribution for a single account.
     *
     * @param  object{account_id: int, product_id: int, adb: string, nisbah_member: string, nisbah_coop: string, liability_coa_id: int}  $account
     * @return array{account_id: int, gross: string, tax: string, net: string, liability_coa_id: int}
     */
    private function calculateAccountDistribution(
        object $account,
        string $revenuePool,
        string $totalWeightedAdb,
        int $branchId
    ): array {
        // Calculate weighted ADB for this account
        $weightedAdb = Money::mul($account->adb, Money::div($account->nisbah_member, '100'));

        // Calculate proportional share
        $proportion = Money::div($weightedAdb, $totalWeightedAdb);
        $grossProfit = Money::mul($revenuePool, $proportion);

        // Calculate tax if profit exceeds threshold
        $threshold = (string) $this->parameters->get('sharia.pph_saving_threshold', $branchId, '240000.00');
        $tax = Money::cmp($grossProfit, $threshold) > 0 ? Money::mul($grossProfit, '0.10') : '0.00';
        $netProfit = Money::sub($grossProfit, $tax);

        return [
            'account_id' => $account->account_id,
            'gross' => $grossProfit,
            'tax' => $tax,
            'net' => $netProfit,
            'liability_coa_id' => $account->liability_coa_id,
        ];
    }

    /**
     * Post consolidated profit distribution journal.
     *
     * Journal structure:
     * Debit: 5-20-01-00 (Hak Pihak Ketiga Atas Bagi Hasil DST) - total gross
     * Credit: 2-10-01-00 or 3-10-01-00 (Liability accounts per product) - total net
     * Credit: 2-30-02-00 (Utang PPh Pasal 4 Ayat 2) - total tax
     *
     * @param  array<int, array{account_id: int, gross: string, tax: string, net: string, liability_coa_id: int}>  $distributions
     */
    private function postDistributionJournal(
        int $branchId,
        string $transactionDate,
        string $refType,
        int $refId,
        string $yyyymm,
        array $distributions,
        string $totalGross,
        string $totalTax,
        string $totalNet,
        int $supervisorUserId
    ): void {
        $lines = [];

        // Debit: Hak Pihak Ketiga (contra-revenue)
        $expenseCoaId = $this->coaId('5-20-01-00');
        $lines[] = new JournalLine(
            coaId: $expenseCoaId,
            debit: $totalGross,
            credit: '0.00',
            lineMemo: "Distribusi Bagi Hasil {$yyyymm}"
        );

        // Credit: Group by liability_coa_id and sum net amounts
        $liabilityGroups = [];
        foreach ($distributions as $dist) {
            $coaId = $dist['liability_coa_id'];
            if (! isset($liabilityGroups[$coaId])) {
                $liabilityGroups[$coaId] = '0.00';
            }
            $liabilityGroups[$coaId] = Money::add($liabilityGroups[$coaId], $dist['net']);
        }

        foreach ($liabilityGroups as $coaId => $amount) {
            $lines[] = new JournalLine(
                coaId: $coaId,
                debit: '0.00',
                credit: $amount,
                lineMemo: "Distribusi Bagi Hasil {$yyyymm}"
            );
        }

        // Credit: Tax if applicable
        if (Money::cmp($totalTax, '0.00') > 0) {
            $taxCoaId = $this->coaId('2-30-02-00');
            $lines[] = new JournalLine(
                coaId: $taxCoaId,
                debit: '0.00',
                credit: $totalTax,
                lineMemo: "PPh Final 10% Bagi Hasil {$yyyymm}"
            );
        }

        $journalNumber = sprintf('JV/PDIST/%03d/%s', $branchId, $yyyymm);

        $entry = new JournalEntry(
            journalNumber: $journalNumber,
            branchId: $branchId,
            transactionDate: $transactionDate,
            referenceType: $refType,
            referenceId: $refId,
            description: "Distribusi Bagi Hasil Mudharabah {$yyyymm}",
            createdBy: $supervisorUserId,
            lines: $lines,
        );

        $this->journalEngine->post($entry);
    }

    private function assertPeriodOpen(int $branchId, string $transactionDate): void
    {
        $period = AccountingPeriod::query()
            ->where('branch_id', $branchId)
            ->whereDate('business_date', $transactionDate)
            ->first();

        if ($period === null) {
            throw new RuntimeException("Periode akuntansi untuk cabang #{$branchId} tanggal {$transactionDate} tidak ditemukan.");
        }

        // Hanya periode CLOSED yang menolak posting (AGENTS.md §3.C.3); status
        // CLOSING_IN_PROGRESS tetap mengizinkan posting internal pipeline.
        if ($period->status === AccountingPeriodStatus::CLOSED) {
            throw new RuntimeException("Periode akuntansi untuk cabang #{$branchId} tanggal {$transactionDate} sudah ditutup (status: {$period->status->value}).");
        }
    }

    /**
     * @return array{gross: string, tax: string, net: string}
     */
    private function getDistributionSummary(int $branchId, string $yyyymm): array
    {
        $refType = 'PROFIT_DIST';
        $refId = (int) ($branchId.$yyyymm);

        $header = DB::table('journal_headers')
            ->where('reference_type', $refType)
            ->where('reference_id', $refId)
            ->where('branch_id', $branchId)
            ->first();

        if ($header === null) {
            return ['gross' => '0.00', 'tax' => '0.00', 'net' => '0.00'];
        }

        $gross = Money::add((string) $header->total_debit, '0');

        // Get tax from journal details (2-30-02-00)
        $taxCoaId = $this->coaId('2-30-02-00');
        $tax = DB::table('journal_details')
            ->where('journal_header_id', $header->id)
            ->where('coa_id', $taxCoaId)
            ->value('credit') ?? '0.00';

        $net = Money::sub($gross, Money::add((string) $tax, '0'));

        return ['gross' => $gross, 'tax' => Money::add((string) $tax, '0'), 'net' => $net];
    }

    /**
     * Legacy method for simple profit distribution (backward compatibility).
     *
     * @deprecated Use distributeMonthlyProfit() for comprehensive ADB-based distribution
     */
    public function distribute(int $branchId, string $yyyymm, string $grossAmount, string $transactionDate, int $actorId): ProfitDistributionResult
    {
        $refId = (int) ($branchId.$yyyymm);
        $exists = DB::table('journal_headers')
            ->where('reference_type', 'PROFIT_DIST')
            ->where('reference_id', $refId)
            ->exists();

        if ($exists) {
            return new ProfitDistributionResult(
                Money::add($grossAmount, '0', 2),
                '0.00',
                Money::add($grossAmount, '0', 2),
                true
            );
        }

        $gross = Money::add($grossAmount, '0', 2);
        $threshold = (string) $this->parameters->get('sharia.pph_saving_threshold', $branchId, '240000.00');
        $tax = Money::cmp($gross, $threshold) === 1 ? Money::mul($gross, '0.10') : '0.00';
        $net = Money::sub($gross, $tax);

        $expenseCoa = $this->coaId('5-20-01-00');
        $liabilityCoa = $this->coaId('2-10-01-00');
        $taxCoa = $this->coaId('2-30-02-00');

        $lines = [
            new JournalLine($expenseCoa, $gross, '0.00'),
            new JournalLine($liabilityCoa, '0.00', $net),
        ];

        if (Money::cmp($tax, '0.00') === 1) {
            $lines[] = new JournalLine($taxCoa, '0.00', $tax);
        }

        $this->journalEngine->post(new JournalEntry(
            'JV/PDIST/'.$branchId.'-'.$yyyymm,
            $branchId,
            $transactionDate,
            'PROFIT_DIST',
            $refId,
            'Distribusi bagi hasil '.$branchId.'-'.$yyyymm,
            $actorId,
            $lines,
        ));

        return new ProfitDistributionResult($gross, $tax, $net);
    }

    private function coaId(string $code): int
    {
        $id = CoaAccount::query()->where('code', $code)->value('id');
        if ($id === null) {
            throw new RuntimeException("Akun COA [{$code}] tidak ditemukan.");
        }

        return (int) $id;
    }
}
