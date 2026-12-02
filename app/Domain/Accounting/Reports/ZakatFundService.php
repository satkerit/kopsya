<?php

declare(strict_types=1);

namespace App\Domain\Accounting\Reports;

use App\Domain\Accounting\Dto\ReportLine;
use Illuminate\Support\Facades\DB;

final class ZakatFundService
{
    /**
     * Generate Zakat Fund Report (Laporan Dana Zakat) - Off-Balance Sheet.
     * Account category: ZAKAT_FUND (8-xx-xx-xx).
     * Per PSAK 401, zakat funds are reported separately from main balance sheet.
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

        $lines->push(new ReportLine('', 'LAPORAN DANA ZAKAT', '0.00', 0, false, 'header'));
        $lines->push(new ReportLine('', '(Off-Balance Sheet Report)', '0.00', 0, false, 'subheader'));
        $lines->push(new ReportLine('', '', '0.00', 0, false, 'blank'));

        // Opening balance
        $opening = $this->getZakatBalance($branchId, $fromDate, $consolidated, true);

        // Sources section (Credit side - Penerimaan)
        $lines->push(new ReportLine('', 'SUMBER DANA ZAKAT:', '0.00', 0, false, 'subheader'));
        $lines->push(new ReportLine('', '  Saldo Awal Periode', $opening, 0, false, 'detail'));

        $entityZakat = $this->getMovement($branchId, $fromDate, $toDate, $consolidated, '8-10-01%'); // Zakat Entitas
        $memberZakat = $this->getMovement($branchId, $fromDate, $toDate, $consolidated, '8-10-02%'); // Zakat Anggota
        $otherZakat = $this->getMovement($branchId, $fromDate, $toDate, $consolidated, '8-10%', ['8-10-01%', '8-10-02%']);

        $lines->push(new ReportLine('8-10-01-00', '  Zakat Entitas (dari SHU)', $entityZakat, 0, false, 'detail'));
        $lines->push(new ReportLine('8-10-02-00', '  Zakat Anggota', $memberZakat, 0, false, 'detail'));
        if (bccomp($otherZakat, '0.00', 2) !== 0) {
            $lines->push(new ReportLine('', '  Penerimaan Zakat Lainnya', $otherZakat, 0, false, 'detail'));
        }

        $totalReceived = bcadd(bcadd($entityZakat, $memberZakat, 2), $otherZakat, 2);
        $lines->push(new ReportLine('', 'Total Penerimaan Dana Zakat', $totalReceived, 0, false, 'subtotal'));

        // Uses section (Debit side - Penyaluran ke 8 Asnaf)
        $lines->push(new ReportLine('', '', '0.00', 0, false, 'blank'));
        $lines->push(new ReportLine('', 'PENYALURAN DANA ZAKAT (8 Asnaf):', '0.00', 0, false, 'subheader'));

        $fakir = $this->getMovement($branchId, $fromDate, $toDate, $consolidated, '8-20-01%');
        $miskin = $this->getMovement($branchId, $fromDate, $toDate, $consolidated, '8-20-02%');
        $amil = $this->getMovement($branchId, $fromDate, $toDate, $consolidated, '8-20-03%');
        $muallaf = $this->getMovement($branchId, $fromDate, $toDate, $consolidated, '8-20-04%');
        $riqab = $this->getMovement($branchId, $fromDate, $toDate, $consolidated, '8-20-05%');
        $gharim = $this->getMovement($branchId, $fromDate, $toDate, $consolidated, '8-20-06%');
        $fisabilillah = $this->getMovement($branchId, $fromDate, $toDate, $consolidated, '8-20-07%');
        $ibnsabil = $this->getMovement($branchId, $fromDate, $toDate, $consolidated, '8-20-08%');

        $lines->push(new ReportLine('8-20-01-00', '  Fakir', bcmul($fakir, '-1', 2), 0, false, 'detail'));
        $lines->push(new ReportLine('8-20-02-00', '  Miskin', bcmul($miskin, '-1', 2), 0, false, 'detail'));
        $lines->push(new ReportLine('8-20-03-00', '  Amil', bcmul($amil, '-1', 2), 0, false, 'detail'));
        $lines->push(new ReportLine('8-20-04-00', '  Muallaf', bcmul($muallaf, '-1', 2), 0, false, 'detail'));
        $lines->push(new ReportLine('8-20-05-00', '  Riqab', bcmul($riqab, '-1', 2), 0, false, 'detail'));
        $lines->push(new ReportLine('8-20-06-00', '  Gharim', bcmul($gharim, '-1', 2), 0, false, 'detail'));
        $lines->push(new ReportLine('8-20-07-00', '  Fisabilillah', bcmul($fisabilillah, '-1', 2), 0, false, 'detail'));
        $lines->push(new ReportLine('8-20-08-00', '  Ibnu Sabil', bcmul($ibnsabil, '-1', 2), 0, false, 'detail'));

        $totalDistributed = bcmul(
            bcadd(
                bcadd(bcadd(bcadd($fakir, $miskin, 2), bcadd($amil, $muallaf, 2), 2), bcadd(bcadd($riqab, $gharim, 2), bcadd($fisabilillah, $ibnsabil, 2), 2), 2),
                '0',
                2
            ),
            '-1',
            2
        );
        $lines->push(new ReportLine('', 'Total Penyaluran Dana Zakat', $totalDistributed, 0, false, 'subtotal'));

        // Closing balance
        $lines->push(new ReportLine('', '', '0.00', 0, false, 'blank'));
        $closing = $this->getZakatBalance($branchId, $toDate, $consolidated, false);
        $lines->push(new ReportLine('', 'SALDO AKHIR DANA ZAKAT', $closing, 0, false, 'total'));

        // Verification
        $calculated = bcadd(bcsub($opening, $totalDistributed, 2), $totalReceived, 2);
        $balanced = bccomp($calculated, $closing, 2) === 0;
        if (! $balanced) {
            $lines->push(new ReportLine('', '  [Peringatan: Saldo tidak seimbang]', '0.00', 0, false, 'warning'));
        }

        return ['lines' => $lines->all()];
    }

    private function getZakatBalance(int $branchId, string $date, bool $consolidated, bool $opening): string
    {
        $field = $opening ? 'opening_balance' : 'closing_balance';

        $amount = DB::table('coa_accounts as ca')
            ->join('branch_coa_balances as bcb', 'bcb.coa_id', '=', 'ca.id')
            ->where('bcb.branch_id', $branchId)
            ->where('bcb.period_date', $date)
            ->where('ca.category', 'ZAKAT_FUND')
            ->when($consolidated, fn ($q) => $q->where('ca.is_rak', false))
            ->selectRaw("COALESCE(SUM(CASE WHEN ca.normal_balance='CREDIT' THEN bcb.{$field} ELSE -bcb.{$field} END), 0) as amount")
            ->value('amount') ?? '0.00';

        return bcadd((string) $amount, '0', 2);
    }

    private function getMovement(int $branchId, string $fromDate, string $toDate, bool $consolidated, string $codeLike, array $exclude = []): string
    {
        $query = DB::table('coa_accounts as ca')
            ->join('branch_coa_balances as bcb', 'bcb.coa_id', '=', 'ca.id')
            ->where('bcb.branch_id', $branchId)
            ->whereBetween('bcb.period_date', [$fromDate, $toDate])
            ->where('ca.code', 'like', $codeLike)
            ->when($consolidated, fn ($q) => $q->where('ca.is_rak', false));

        foreach ($exclude as $excludePattern) {
            $query->where('ca.code', 'not like', $excludePattern);
        }

        $amount = $query->selectRaw("COALESCE(SUM(CASE WHEN ca.normal_balance='CREDIT' THEN bcb.credit_mutation - bcb.debit_mutation ELSE bcb.debit_mutation - bcb.credit_mutation END), 0) as amount")
            ->value('amount') ?? '0.00';

        return bcadd((string) $amount, '0', 2);
    }
}
