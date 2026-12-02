<?php

declare(strict_types=1);

namespace App\Domain\Closing;

use App\Domain\Accounting\Dto\JournalEntry;
use App\Domain\Accounting\Dto\JournalLine;
use App\Domain\Accounting\JournalEngineService;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Closing\Enums\AccountingPeriodStatus;
use App\Domain\Closing\Models\AccountingPeriod;
use App\Domain\Parameter\ParameterService;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Complete Closing Pipeline Service integrating EOD, EOM, and EOY processes.
 * Uses pg_try_advisory_xact_lock to prevent concurrent closing.
 * Integrates with ProfitDistributionService, CkpnProvisionService, ShuDistributionService.
 */
final class ClosingPipelineService
{
    public function __construct(
        private readonly ParameterService $parameters,
        private readonly ProfitDistributionService $profitDistribution,
        private readonly CkpnProvisionService $ckpnProvision,
        private readonly JournalEngineService $journalEngine,
    ) {}

    /**
     * Run closing pipeline for a business date.
     *
     * @return array{status:string,branch_id:int,closed_date:string,rak_validated:bool,eom_executed:bool,eoy_executed:bool}
     */
    public function runClosingPipeline(string $businessDate, int $branchId, int $supervisorUserId): array
    {
        $date = Carbon::parse($businessDate);
        $isEndOfMonth = $date->isLastOfMonth();
        $isEndOfYear = ($isEndOfMonth && $date->month === 12);
        $bizDateStr = $date->toDateString();

        $headOfficeId = (int) $this->parameters->get('general.head_office_branch_id', null, 1);
        $isHeadOffice = ($branchId === $headOfficeId);

        return DB::transaction(function () use ($date, $branchId, $isEndOfMonth, $isEndOfYear, $supervisorUserId, $bizDateStr, $isHeadOffice): array {
            // Transaction-Level Advisory Lock per cabang mencegah eksekusi closing ganda
            $lockAcquired = DB::selectOne('SELECT pg_try_advisory_xact_lock(990011, ?) as locked', [$branchId])->locked;
            if (! $lockAcquired) {
                throw new RuntimeException("Proses tutup buku cabang #{$branchId} sedang berjalan pada sesi lain.");
            }

            $period = AccountingPeriod::query()
                ->where('branch_id', $branchId)
                ->whereDate('business_date', $bizDateStr)
                ->lockForUpdate()
                ->first();

            if ($period === null) {
                throw new RuntimeException('Periode tidak ditemukan.');
            }

            if ($period->status !== AccountingPeriodStatus::OPEN) {
                throw new RuntimeException('Periode sudah ditutup atau sedang diproses.');
            }

            // Tandai periode CLOSING_IN_PROGRESS agar transaksi baru ditolak (Period Lock)
            $period->update(['status' => AccountingPeriodStatus::CLOSING_IN_PROGRESS, 'closed_by' => $supervisorUserId]);

            // 1. EOD: Validasi Kas Teller, Rekonsiliasi RAK, Snapshot & Roll-up cabang
            if ($isHeadOffice) {
                $this->validateGlobalRakZeroSum($bizDateStr);
            }
            $this->snapshotSavingDailyBalances($bizDateStr, $branchId);
            $this->processFinancingAgingAndCollectibility($bizDateStr, $branchId);
            $this->rollupDailyCoaBalances($bizDateStr, $branchId);

            // 2. EOM: Profit Distribution Engine (Bagi Hasil Mudharabah) & CKPN PSAK 459
            if ($isEndOfMonth) {
                $this->profitDistribution->distributeMonthlyProfit($date->year, $date->month, $branchId, $supervisorUserId);
                $this->ckpnProvision->calculateAndPostCkpn($date->year, $date->month, $branchId, $supervisorUserId);
                $this->rollupDailyCoaBalances($bizDateStr, $branchId);
            }

            // 3. EOY: Tutup Akun Pendapatan & Beban ke SHU Tahun Berjalan
            if ($isEndOfYear) {
                $this->closeNominalAccountsToShu($date->year, $bizDateStr, $branchId, $supervisorUserId);
                $this->rollupDailyCoaBalances($bizDateStr, $branchId);
            }

            $period->update([
                'status' => AccountingPeriodStatus::CLOSED,
                'eod_completed_at' => now(),
                'eom_completed_at' => $isEndOfMonth ? now() : null,
                'eoy_completed_at' => $isEndOfYear ? now() : null,
                'closed_by' => $supervisorUserId,
            ]);

            return [
                'status' => 'CLOSED_SUCCESS',
                'branch_id' => $branchId,
                'closed_date' => $bizDateStr,
                'rak_validated' => $isHeadOffice,
                'eom_executed' => $isEndOfMonth,
                'eoy_executed' => $isEndOfYear,
            ];
        });
    }

    /**
     * Close day (EOD only) - simplified for existing test compatibility.
     */
    public function closeDay(int $branchId, string $businessDate, int $actorId): void
    {
        DB::transaction(function () use ($branchId, $businessDate, $actorId): void {
            $locked = DB::selectOne('SELECT pg_try_advisory_xact_lock(990011, ?) AS locked', [$branchId]);
            if (! $locked || ! $locked->locked) {
                throw new RuntimeException("Closing cabang {$branchId} sedang berjalan.");
            }

            $period = AccountingPeriod::query()->where('branch_id', $branchId)->whereDate('business_date', $businessDate)->lockForUpdate()->first();
            if ($period === null) {
                throw new RuntimeException('Periode tidak ditemukan.');
            }
            if ($period->status !== AccountingPeriodStatus::OPEN) {
                throw new RuntimeException('Periode sudah ditutup atau sedang diproses.');
            }

            $period->update(['status' => AccountingPeriodStatus::CLOSING_IN_PROGRESS, 'closed_by' => $actorId]);

            // Perform EOD tasks
            $this->snapshotSavingDailyBalances($businessDate, $branchId);
            $this->rollupDailyCoaBalances($businessDate, $branchId);

            $period->update(['status' => AccountingPeriodStatus::CLOSED, 'eod_completed_at' => now(), 'closed_by' => $actorId]);
        });
    }

    /**
     * Rekonsiliasi global RAK (Aktiva == Pasiva) untuk tingkat konsolidasi Kantor Pusat.
     */
    private function validateGlobalRakZeroSum(string $bizDate): void
    {
        $rakAssetId = (int) $this->parameters->get('accounting.rak_asset_coa_id');
        $rakLiabilityId = (int) $this->parameters->get('accounting.rak_liability_coa_id');

        $netAsset = Money::add((string) (
            DB::table('journal_details')
                ->where('coa_id', $rakAssetId)
                ->whereDate('transaction_date', '<=', $bizDate)
                ->selectRaw('COALESCE(SUM(debit - credit), 0) as total')
                ->value('total') ?? '0.00'
        ), '0', 2);

        $netLiability = Money::add((string) (
            DB::table('journal_details')
                ->where('coa_id', $rakLiabilityId)
                ->whereDate('transaction_date', '<=', $bizDate)
                ->selectRaw('COALESCE(SUM(credit - debit), 0) as total')
                ->value('total') ?? '0.00'
        ), '0', 2);

        if (Money::cmp($netAsset, $netLiability) !== 0) {
            throw new RuntimeException("EOD GAGAL: Saldo RAK tidak seimbang (Aktiva: {$netAsset} vs Pasiva: {$netLiability}).");
        }
    }

    /**
     * Snapshot saving daily balances for EOD.
     */
    private function snapshotSavingDailyBalances(string $bizDate, int $branchId): void
    {
        DB::statement('
            INSERT INTO saving_daily_balances
                (saving_account_id, branch_id, product_id, balance_date, eod_balance, nisbah_member, nisbah_coop)
            SELECT
                sa.id, sa.branch_id, sa.saving_product_id, ?, sa.balance, sp.nisbah_member, sp.nisbah_coop
            FROM saving_accounts sa
            JOIN saving_products sp ON sp.id = sa.saving_product_id
            WHERE sa.status = \'ACTIVE\'
              AND sa.branch_id = ?
            ON CONFLICT (saving_account_id, balance_date)
            DO UPDATE SET eod_balance = EXCLUDED.eod_balance
        ', [$bizDate, $branchId]);
    }

    /**
     * Process financing aging and collectibility (placeholder for future implementation).
     */
    private function processFinancingAgingAndCollectibility(string $bizDate, int $branchId): void
    {
        // Placeholder: In production, this would update collectibility status
        // based on Days Past Due calculation
    }

    /**
     * Roll-up mutasi harian ke branch_coa_balances per (cabang, akun, tanggal).
     */
    private function rollupDailyCoaBalances(string $bizDate, int $branchId): void
    {
        DB::statement("
            WITH daily AS (
                SELECT
                    h.branch_id,
                    d.coa_id,
                    COALESCE(SUM(d.debit), 0)  AS debit_mutation,
                    COALESCE(SUM(d.credit), 0) AS credit_mutation
                FROM journal_details d
                JOIN journal_headers h
                  ON h.id = d.journal_header_id
                 AND h.transaction_date = d.transaction_date
                WHERE d.transaction_date = ?
                  AND h.branch_id = ?
                GROUP BY h.branch_id, d.coa_id
            )
            INSERT INTO branch_coa_balances
                (branch_id, coa_id, period_date, opening_balance, debit_mutation, credit_mutation, closing_balance)
            SELECT
                daily.branch_id,
                daily.coa_id,
                ?,
                COALESCE(prev.closing_balance, 0.00),
                daily.debit_mutation,
                daily.credit_mutation,
                COALESCE(prev.closing_balance, 0.00)
                    + CASE WHEN c.normal_balance = 'DEBIT'
                           THEN daily.debit_mutation - daily.credit_mutation
                           ELSE daily.credit_mutation - daily.debit_mutation
                      END
            FROM daily
            JOIN coa_accounts c ON c.id = daily.coa_id
            LEFT JOIN branch_coa_balances prev
              ON prev.branch_id = daily.branch_id
             AND prev.coa_id = daily.coa_id
             AND prev.period_date = (?::date - INTERVAL '1 day')::date
            ON CONFLICT (branch_id, coa_id, period_date)
            DO UPDATE SET
                opening_balance = EXCLUDED.opening_balance,
                debit_mutation  = EXCLUDED.debit_mutation,
                credit_mutation = EXCLUDED.credit_mutation,
                closing_balance = EXCLUDED.closing_balance
        ", [$bizDate, $branchId, $bizDate, $bizDate]);
    }

    /**
     * Close nominal accounts (revenue & expense) to SHU Tahun Berjalan at year-end.
     */
    private function closeNominalAccountsToShu(int $year, string $bizDate, int $branchId, int $supervisorUserId): void
    {
        // Akun nominal = Pendapatan (5-*) dan Beban (6-*).
        $nominalAccounts = CoaAccount::query()
            ->where(function ($query): void {
                $query->where('code', 'like', '5-%')->orWhere('code', 'like', '6-%');
            })
            ->where('is_header', false)
            ->get(['id', 'code']);

        $lines = [];
        $netDebit = '0.00';

        foreach ($nominalAccounts as $account) {
            // Saldo debit-positif: SUM(debit - credit).
            $balance = $this->getAccountBalance($account->id, $branchId, $bizDate);
            if (Money::cmp($balance, '0.00') === 0) {
                continue;
            }

            if (Money::cmp($balance, '0.00') > 0) {
                // Saldo debit → kredit untuk menutup (mis. akun beban).
                $lines[] = new JournalLine($account->id, '0.00', $balance, null, null, 'Tutup Buku '.$account->code);
            } else {
                // Saldo kredit → debit untuk menutup (mis. akun pendapatan).
                $lines[] = new JournalLine($account->id, Money::sub('0.00', $balance), '0.00', null, null, 'Tutup Buku '.$account->code);
            }

            $netDebit = Money::add($netDebit, $balance);
        }

        if ($lines === []) {
            return; // Tidak ada akun nominal untuk ditutup.
        }

        // Selisih dibukukan ke SHU Tahun Berjalan agar jurnal tetap seimbang.
        $shuCoaId = $this->coaId('4-30-01-00');
        if (Money::cmp($netDebit, '0.00') < 0) {
            // Laba: nominal bersaldo kredit → kredit SHU.
            $lines[] = new JournalLine($shuCoaId, '0.00', Money::sub('0.00', $netDebit), null, null, 'SHU Tahun '.$year);
        } elseif (Money::cmp($netDebit, '0.00') > 0) {
            // Rugi: nominal bersaldo debit → debit SHU.
            $lines[] = new JournalLine($shuCoaId, $netDebit, '0.00', null, null, 'Rugi Tahun '.$year);
        }

        $this->journalEngine->post(new JournalEntry(
            'JV/EOY/'.$branchId.'/'.$year,
            $branchId,
            $bizDate,
            'EOY_CLOSING',
            $branchId,
            'Tutup Buku Akhir Tahun '.$year,
            $supervisorUserId,
            $lines,
        ));
    }

    /**
     * Get debit-positive account balance (SUM(debit - credit)) up to a date.
     */
    private function getAccountBalance(int $coaId, int $branchId, string $upToDate): string
    {
        $balance = DB::table('journal_details')
            ->join('journal_headers', function ($join) {
                $join->on('journal_headers.id', '=', 'journal_details.journal_header_id')
                    ->on('journal_headers.transaction_date', '=', 'journal_details.transaction_date');
            })
            ->where('journal_headers.branch_id', $branchId)
            ->where('journal_details.coa_id', $coaId)
            ->whereDate('journal_details.transaction_date', '<=', $upToDate)
            ->selectRaw('COALESCE(SUM(journal_details.debit - journal_details.credit), 0) as balance')
            ->value('balance');

        return Money::add((string) ($balance ?? '0.00'), '0', 2);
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
