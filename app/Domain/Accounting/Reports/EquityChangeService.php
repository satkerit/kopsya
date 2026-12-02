<?php

declare(strict_types=1);

namespace App\Domain\Accounting\Reports;

use App\Domain\Accounting\Dto\ReportLine;
use Illuminate\Support\Facades\DB;

final class EquityChangeService
{
    /**
     * Generate Equity Change Statement (Laporan Perubahan Ekuitas).
     * Shows movement of cooperative equity accounts during the period.
     *
     * @param  int|null  $branchId  Branch ID (null for consolidated)
     * @param  string|null  $fromDate  Start date (Y-m-d, defaults to current month)
     * @param  string|null  $toDate  End date (Y-m-d, defaults to today)
     * @param  bool  $consolidated  Exclude RAK when true
     * @return array{lines: array<int, ReportLine>}
     */
    public function generate(
        ?int $branchId = null,
        ?string $fromDate = null,
        ?string $toDate = null,
        bool $consolidated = false
    ): array {
        $branchId = (int) $branchId;
        $fromDate ??= date('Y-m-01');
        $toDate ??= date('Y-m-d');

        $lines = collect();

        // Get equity accounts grouped by type
        $accounts = DB::table('coa_accounts as ca')
            ->where('ca.category', 'EQUITY')
            ->where('ca.is_header', false)
            ->when($consolidated, fn ($q) => $q->where('ca.is_rak', false))
            ->orderBy('ca.code')
            ->get(['id', 'code', 'name']);

        $totalOpening = '0.00';
        $totalAdditions = '0.00';
        $totalReductions = '0.00';
        $totalClosing = '0.00';

        $lines->push(new ReportLine('', 'LAPORAN PERUBAHAN EKUITAS KOPERASI', '0.00', 0, false, 'header'));
        $lines->push(new ReportLine('', '', '0.00', 0, false, 'blank'));

        foreach ($accounts as $account) {
            $opening = $this->getBalance($account->id, $branchId, $fromDate, true);
            $debit = $this->getMutation($account->id, $branchId, $fromDate, $toDate, 'debit');
            $credit = $this->getMutation($account->id, $branchId, $fromDate, $toDate, 'credit');
            $closing = $this->getBalance($account->id, $branchId, $toDate, false);

            // For equity (credit normal): credit = additions, debit = reductions
            $additions = $credit;
            $reductions = bcmul($debit, '-1', 2);

            $lines->push(new ReportLine($account->code, $account->name, '0.00', 0, false, 'subheader'));
            $lines->push(new ReportLine('', '  Saldo Awal', $opening, 0, false, 'detail'));
            $lines->push(new ReportLine('', '  Penambahan', $additions, 0, false, 'detail'));
            $lines->push(new ReportLine('', '  Pengurangan', $reductions, 0, false, 'detail'));
            $lines->push(new ReportLine('', '  Saldo Akhir', $closing, 0, false, 'subtotal'));

            $totalOpening = bcadd($totalOpening, $opening, 2);
            $totalAdditions = bcadd($totalAdditions, $additions, 2);
            $totalReductions = bcadd($totalReductions, $reductions, 2);
            $totalClosing = bcadd($totalClosing, $closing, 2);
        }

        $lines->push(new ReportLine('', '', '0.00', 0, false, 'blank'));
        $lines->push(new ReportLine('', 'TOTAL EKUITAS', '0.00', 0, false, 'header'));
        $lines->push(new ReportLine('', '  Saldo Awal Periode', $totalOpening, 0, false, 'detail'));
        $lines->push(new ReportLine('', '  Total Penambahan', $totalAdditions, 0, false, 'detail'));
        $lines->push(new ReportLine('', '  Total Pengurangan', $totalReductions, 0, false, 'detail'));
        $lines->push(new ReportLine('', '  Saldo Akhir Periode', $totalClosing, 0, false, 'total'));

        return ['lines' => $lines->all()];
    }

    private function getBalance(int $coaId, int $branchId, string $date, bool $opening): string
    {
        $field = $opening ? 'opening_balance' : 'closing_balance';

        $amount = DB::table('branch_coa_balances')
            ->where('coa_id', $coaId)
            ->where('branch_id', $branchId)
            ->where('period_date', $date)
            ->value($field) ?? '0.00';

        return bcadd((string) $amount, '0', 2);
    }

    private function getMutation(int $coaId, int $branchId, string $fromDate, string $toDate, string $side): string
    {
        $field = $side === 'debit' ? 'debit_mutation' : 'credit_mutation';

        $amount = DB::table('branch_coa_balances')
            ->where('coa_id', $coaId)
            ->where('branch_id', $branchId)
            ->whereBetween('period_date', [$fromDate, $toDate])
            ->sum($field) ?? '0.00';

        return bcadd((string) $amount, '0', 2);
    }
}
