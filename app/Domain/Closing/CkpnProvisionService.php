<?php

declare(strict_types=1);

namespace App\Domain\Closing;

use App\Domain\Accounting\Dto\JournalEntry;
use App\Domain\Accounting\Dto\JournalLine;
use App\Domain\Accounting\JournalEngineService;
use App\Domain\Closing\Dto\CkpnProvisionResult;
use App\Domain\Closing\Enums\AccountingPeriodStatus;
use App\Domain\Closing\Models\AccountingPeriod;
use App\Domain\Parameter\ParameterService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Calculate and post monthly CKPN (Cadangan Kerugian Penurunan Nilai) provisions
 * for the financing portfolio per PSAK 459.
 *
 * Provision rates are determined by kolektibilitas (collectibility) based on DPD:
 * - Kol 1 (Lancar): DPD <= dpd_kol_1_max → ckpn_rate_kol_1
 * - Kol 2 (Kurang Lancar): DPD <= dpd_kol_2_max → ckpn_rate_kol_2
 * - Kol 3 (Diragukan): DPD <= dpd_kol_3_max → ckpn_rate_kol_3
 * - Kol 4 (Macet): DPD > dpd_kol_3_max → ckpn_rate_kol_4
 *
 * Only INCREMENTAL provision is posted (required - existing).
 */
final class CkpnProvisionService
{
    private const EXPENSE_COA = '6-30-01-00'; // Beban Pembentukan CKPN Pembiayaan

    private const PROVISION_COA = '1-39-01-00'; // Cadangan Kerugian Penurunan Nilai (contra-asset)

    public function __construct(
        private readonly ParameterService $parameterService,
        private readonly JournalEngineService $journalEngine,
    ) {}

    public function calculateAndPostCkpn(
        int $year,
        int $month,
        int $branchId,
        int $supervisorUserId
    ): CkpnProvisionResult {
        $this->assertPeriodOpen($branchId, $year, $month);

        return DB::transaction(function () use ($year, $month, $branchId, $supervisorUserId): CkpnProvisionResult {
            $referenceId = $this->referenceId($branchId, $year, $month);

            // Check idempotency: if provision already posted this period
            $existingJournal = DB::table('journal_headers')
                ->where('branch_id', $branchId)
                ->where('reference_type', 'CKPN_PROVISION')
                ->where('reference_id', $referenceId)
                ->first();

            if ($existingJournal !== null) {
                return new CkpnProvisionResult(
                    branchId: $branchId,
                    year: $year,
                    month: $month,
                    totalProvisionRequired: '0.00',
                    totalProvisionExisting: '0.00',
                    totalProvisionIncremental: '0.00',
                    journalId: (int) $existingJournal->id,
                    details: [],
                    skipped: true,
                );
            }

            $rates = $this->loadProvisionRates($branchId);
            $dpdThresholds = $this->loadDpdThresholds($branchId);

            $details = [];
            $totalRequired = '0.00';

            // Calculate provision for each active financing account
            DB::table('financing_accounts')
                ->where('branch_id', $branchId)
                ->where('status', 'ACTIVE')
                ->orderBy('id')
                ->chunkById(100, function ($accounts) use ($rates, $dpdThresholds, &$details, &$totalRequired): void {
                    foreach ($accounts as $account) {
                        $dpd = $this->calculateDpd((int) $account->id);
                        $kolektibilitas = $this->determineKolektibilitas($dpd, $dpdThresholds);
                        $rate = $rates[$kolektibilitas];

                        $outstanding = Money::add(
                            (string) $account->outstanding_principal,
                            (string) $account->outstanding_margin
                        );

                        // Calculate required provision: outstanding * rate / 100
                        $provisionRequired = Money::mul($outstanding, $rate);
                        $provisionRequired = Money::div($provisionRequired, '100');

                        $totalRequired = Money::add($totalRequired, $provisionRequired);

                        $details[] = [
                            'financing_account_id' => (int) $account->id,
                            'kolektibilitas' => $kolektibilitas,
                            'dpd' => $dpd,
                            'outstanding' => $outstanding,
                            'rate' => $rate,
                            'provision_required' => $provisionRequired,
                            'provision_existing' => '0.00', // Will be calculated below
                            'provision_incremental' => $provisionRequired, // Will be adjusted below
                        ];
                    }
                }, 'id');

            // Get existing provision balance from journal_details
            $existingProvision = $this->getExistingProvisionBalance($branchId);

            // Calculate incremental provision
            $incrementalProvision = Money::sub($totalRequired, $existingProvision);

            // Adjust details with existing provision proportionally
            if (count($details) > 0) {
                foreach ($details as &$detail) {
                    $proportion = Money::div($detail['provision_required'], $totalRequired);
                    $detailExisting = Money::mul($existingProvision, $proportion);
                    $detailIncremental = Money::sub($detail['provision_required'], $detailExisting);

                    $detail['provision_existing'] = $detailExisting;
                    $detail['provision_incremental'] = $detailIncremental;
                }
                unset($detail);
            }

            // Post journal only if there's incremental provision
            $journalId = 0;
            if (Money::cmp($incrementalProvision, '0.00') !== 0) {
                $journalId = $this->postProvisionJournal(
                    branchId: $branchId,
                    year: $year,
                    month: $month,
                    amount: $incrementalProvision,
                    supervisorUserId: $supervisorUserId,
                    referenceId: $referenceId,
                );
            }

            return new CkpnProvisionResult(
                branchId: $branchId,
                year: $year,
                month: $month,
                totalProvisionRequired: $totalRequired,
                totalProvisionExisting: $existingProvision,
                totalProvisionIncremental: $incrementalProvision,
                journalId: $journalId,
                details: $details,
            );
        });
    }

    private function calculateDpd(int $financingAccountId): int
    {
        $maxDpd = DB::table('financing_schedules')
            ->where('financing_account_id', $financingAccountId)
            ->whereNull('paid_at')
            ->where('due_date', '<', DB::raw('CURRENT_DATE'))
            ->selectRaw('MAX(CURRENT_DATE - due_date) as max_dpd')
            ->value('max_dpd');

        return $maxDpd !== null ? (int) $maxDpd : 0;
    }

    /**
     * @param  array{kol_1_max: int, kol_2_max: int, kol_3_max: int}  $thresholds
     */
    private function determineKolektibilitas(int $dpd, array $thresholds): int
    {
        if ($dpd <= $thresholds['kol_1_max']) {
            return 1;
        }

        if ($dpd <= $thresholds['kol_2_max']) {
            return 2;
        }

        if ($dpd <= $thresholds['kol_3_max']) {
            return 3;
        }

        return 4;
    }

    /**
     * @return array<int, string>
     */
    private function loadProvisionRates(int $branchId): array
    {
        return [
            1 => (string) $this->parameterService->get('financing.ckpn_rate_kol_1', $branchId, '1.00'),
            2 => (string) $this->parameterService->get('financing.ckpn_rate_kol_2', $branchId, '5.00'),
            3 => (string) $this->parameterService->get('financing.ckpn_rate_kol_3', $branchId, '15.00'),
            4 => (string) $this->parameterService->get('financing.ckpn_rate_kol_4', $branchId, '50.00'),
        ];
    }

    /**
     * @return array{kol_1_max: int, kol_2_max: int, kol_3_max: int}
     */
    private function loadDpdThresholds(int $branchId): array
    {
        return [
            'kol_1_max' => (int) $this->parameterService->get('financing.dpd_kol_1_max', $branchId, 0),
            'kol_2_max' => (int) $this->parameterService->get('financing.dpd_kol_2_max', $branchId, 90),
            'kol_3_max' => (int) $this->parameterService->get('financing.dpd_kol_3_max', $branchId, 180),
        ];
    }

    private function getExistingProvisionBalance(int $branchId): string
    {
        // Get COA ID for provision account
        $coaId = DB::table('coa_accounts')
            ->where('code', self::PROVISION_COA)
            ->value('id');

        if ($coaId === null) {
            throw new RuntimeException('COA '.self::PROVISION_COA.' tidak ditemukan.');
        }

        // Sum credit - debit from journal_details for this COA at this branch
        $result = DB::table('journal_details as jd')
            ->join('journal_headers as jh', 'jd.journal_header_id', '=', 'jh.id')
            ->where('jh.branch_id', $branchId)
            ->where('jd.coa_id', $coaId)
            ->selectRaw('COALESCE(SUM(jd.credit - jd.debit), 0) as balance')
            ->value('balance');

        return Money::add((string) $result, '0', 2);
    }

    private function postProvisionJournal(
        int $branchId,
        int $year,
        int $month,
        string $amount,
        int $supervisorUserId,
        int $referenceId
    ): int {
        $expenseCoaId = $this->getCoaId(self::EXPENSE_COA);
        $provisionCoaId = $this->getCoaId(self::PROVISION_COA);

        $isPositive = Money::cmp($amount, '0.00') === 1;
        $absAmount = $isPositive ? $amount : Money::mul($amount, '-1');

        $lines = $isPositive
            ? [
                // Incremental: add more provision
                new JournalLine($expenseCoaId, $absAmount, '0.00', null, null, 'Pembentukan CKPN'),
                new JournalLine($provisionCoaId, '0.00', $absAmount, null, null, 'CKPN Pembiayaan'),
            ]
            : [
                // Reversal: reduce provision
                new JournalLine($provisionCoaId, $absAmount, '0.00', null, null, 'Pemulihan CKPN'),
                new JournalLine($expenseCoaId, '0.00', $absAmount, null, null, 'Pemulihan Beban CKPN'),
            ];

        $entry = new JournalEntry(
            journalNumber: "CKPN/{$branchId}/{$year}-".str_pad((string) $month, 2, '0', STR_PAD_LEFT),
            branchId: $branchId,
            transactionDate: sprintf('%04d-%02d-%02d', $year, $month, $this->getLastDayOfMonth($year, $month)),
            referenceType: 'CKPN_PROVISION',
            referenceId: $referenceId,
            description: "Pembentukan CKPN Pembiayaan {$year}-".str_pad((string) $month, 2, '0', STR_PAD_LEFT),
            createdBy: $supervisorUserId,
            lines: $lines,
        );

        return $this->journalEngine->post($entry);
    }

    private function getCoaId(string $code): int
    {
        $id = DB::table('coa_accounts')->where('code', $code)->value('id');

        if ($id === null) {
            throw new RuntimeException("COA {$code} tidak ditemukan.");
        }

        return (int) $id;
    }

    private function getLastDayOfMonth(int $year, int $month): int
    {
        return (int) date('t', mktime(0, 0, 0, $month, 1, $year));
    }

    /**
     * Deterministic reference id for a period's provision journal so the
     * idempotency guard can match on (reference_type, reference_id).
     */
    private function referenceId(int $branchId, int $year, int $month): int
    {
        return (int) sprintf('%d%04d%02d', $branchId, $year, $month);
    }

    private function assertPeriodOpen(int $branchId, int $year, int $month): void
    {
        $lastDay = $this->getLastDayOfMonth($year, $month);
        $businessDate = sprintf('%04d-%02d-%02d', $year, $month, $lastDay);

        $period = AccountingPeriod::query()
            ->where('branch_id', $branchId)
            ->whereDate('business_date', $businessDate)
            ->first();

        if ($period === null) {
            throw new RuntimeException("Periode akuntansi {$businessDate} untuk cabang {$branchId} tidak ditemukan.");
        }

        // Hanya periode CLOSED yang menolak posting (AGENTS.md §3.C.3); status
        // CLOSING_IN_PROGRESS tetap mengizinkan posting internal pipeline.
        if ($period->status === AccountingPeriodStatus::CLOSED) {
            throw new RuntimeException("Periode akuntansi {$businessDate} sudah ditutup (status: {$period->status->value}).");
        }
    }
}
