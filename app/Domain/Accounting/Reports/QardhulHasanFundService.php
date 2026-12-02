<?php

declare(strict_types=1);

namespace App\Domain\Accounting\Reports;

use App\Domain\Accounting\Dto\ReportLine;
use Illuminate\Support\Facades\DB;

final class QardhulHasanFundService
{
    /**
     * Generate Qardhul Hasan / Benevolent Fund Report (Laporan Dana Kebajikan) - Off-Balance Sheet.
     * Account category: BENEVOLENT_FUND (9-xx-xx-xx).
     * CRITICAL: Ta'zir (denda keterlambatan) MUST route to 9-10-01-00 per Fatwa DSN-MUI No. 17.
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

        $lines->push(new ReportLine('', 'LAPORAN DANA KEBAJIKAN (QARDHUL HASAN)', '0.00', 0, false, 'header'));
        $lines->push(new ReportLine('', '(Off-Balance Sheet Report)', '0.00', 0, false, 'subheader'));
        $lines->push(new ReportLine('', '', '0.00', 0, false, 'blank'));

        // Opening balance
        $opening = $this->getBenevolentBalance($branchId, $fromDate, $consolidated, true);

        // Sources section (Credit side - Penerimaan)
        $lines->push(new ReportLine('', 'SUMBER DANA KEBAJIKAN:', '0.00', 0, false, 'subheader'));
        $lines->push(new ReportLine('', '  Saldo Awal Periode', $opening, 0, false, 'detail'));

        // Ta'zir - Late payment penalties from financing (MUST be here per DSN-MUI Fatwa No. 17)
        $tazir = $this->getMovement($branchId, $fromDate, $toDate, $consolidated, '9-10-01%');
        $lines->push(new ReportLine('9-10-01-00', '  Denda Keterlambatan (Ta\'zir)', $tazir, 0, false, 'detail'));

        // Non-halal income (unavoidable interest from conventional banks)
        $nonHalal = $this->getMovement($branchId, $fromDate, $toDate, $consolidated, '9-10-02%');
        $lines->push(new ReportLine('9-10-02-00', '  Pendapatan Non-Halal', $nonHalal, 0, false, 'detail'));

        // Donations and other sources
        $donations = $this->getMovement($branchId, $fromDate, $toDate, $consolidated, '9-10-03%');
        if (bccomp($donations, '0.00', 2) !== 0) {
            $lines->push(new ReportLine('9-10-03-00', '  Sumbangan/Infaq', $donations, 0, false, 'detail'));
        }

        // Other benevolent fund sources
        $otherSources = $this->getMovement($branchId, $fromDate, $toDate, $consolidated, '9-10%', ['9-10-01%', '9-10-02%', '9-10-03%']);
        if (bccomp($otherSources, '0.00', 2) !== 0) {
            $lines->push(new ReportLine('', '  Penerimaan Lainnya', $otherSources, 0, false, 'detail'));
        }

        $totalReceived = bcadd(bcadd(bcadd($tazir, $nonHalal, 2), $donations, 2), $otherSources, 2);
        $lines->push(new ReportLine('', 'Total Penerimaan Dana Kebajikan', $totalReceived, 0, false, 'subtotal'));

        // Uses section (Debit side - Penyaluran)
        $lines->push(new ReportLine('', '', '0.00', 0, false, 'blank'));
        $lines->push(new ReportLine('', 'PENYALURAN DANA KEBAJIKAN:', '0.00', 0, false, 'subheader'));

        // Qardhul Hasan loans (benevolent loans)
        $qardhLoans = $this->getMovement($branchId, $fromDate, $toDate, $consolidated, '9-20-01%');
        $lines->push(new ReportLine('9-20-01-00', '  Pembiayaan Qardhul Hasan', bcmul($qardhLoans, '-1', 2), 0, false, 'detail'));

        // Social assistance
        $socialAid = $this->getMovement($branchId, $fromDate, $toDate, $consolidated, '9-20-02%');
        $lines->push(new ReportLine('9-20-02-00', '  Bantuan Sosial', bcmul($socialAid, '-1', 2), 0, false, 'detail'));

        // Educational assistance
        $education = $this->getMovement($branchId, $fromDate, $toDate, $consolidated, '9-20-03%');
        if (bccomp($education, '0.00', 2) !== 0) {
            $lines->push(new ReportLine('9-20-03-00', '  Bantuan Pendidikan', bcmul($education, '-1', 2), 0, false, 'detail'));
        }

        // Health assistance
        $health = $this->getMovement($branchId, $fromDate, $toDate, $consolidated, '9-20-04%');
        if (bccomp($health, '0.00', 2) !== 0) {
            $lines->push(new ReportLine('9-20-04-00', '  Bantuan Kesehatan', bcmul($health, '-1', 2), 0, false, 'detail'));
        }

        // Other uses
        $otherUses = $this->getMovement($branchId, $fromDate, $toDate, $consolidated, '9-20%', ['9-20-01%', '9-20-02%', '9-20-03%', '9-20-04%']);
        if (bccomp($otherUses, '0.00', 2) !== 0) {
            $lines->push(new ReportLine('', '  Penyaluran Lainnya', bcmul($otherUses, '-1', 2), 0, false, 'detail'));
        }

        $totalDisbursed = bcmul(
            bcadd(bcadd(bcadd(bcadd($qardhLoans, $socialAid, 2), $education, 2), $health, 2), $otherUses, 2),
            '-1',
            2
        );
        $lines->push(new ReportLine('', 'Total Penyaluran Dana Kebajikan', $totalDisbursed, 0, false, 'subtotal'));

        // Closing balance
        $lines->push(new ReportLine('', '', '0.00', 0, false, 'blank'));
        $closing = $this->getBenevolentBalance($branchId, $toDate, $consolidated, false);
        $lines->push(new ReportLine('', 'SALDO AKHIR DANA KEBAJIKAN', $closing, 0, false, 'total'));

        // Verification
        $calculated = bcadd(bcsub($opening, $totalDisbursed, 2), $totalReceived, 2);
        $balanced = bccomp($calculated, $closing, 2) === 0;
        if (! $balanced) {
            $lines->push(new ReportLine('', '  [Peringatan: Saldo tidak seimbang]', '0.00', 0, false, 'warning'));
        }

        // Compliance note
        $lines->push(new ReportLine('', '', '0.00', 0, false, 'blank'));
        $lines->push(new ReportLine('', 'Catatan: Denda keterlambatan (Ta\'zir) wajib masuk Dana Kebajikan', '0.00', 0, false, 'note'));
        $lines->push(new ReportLine('', 'sesuai Fatwa DSN-MUI No. 17/DSN-MUI/IX/2000', '0.00', 0, false, 'note'));

        return ['lines' => $lines->all()];
    }

    private function getBenevolentBalance(int $branchId, string $date, bool $consolidated, bool $opening): string
    {
        $field = $opening ? 'opening_balance' : 'closing_balance';

        $amount = DB::table('coa_accounts as ca')
            ->join('branch_coa_balances as bcb', 'bcb.coa_id', '=', 'ca.id')
            ->where('bcb.branch_id', $branchId)
            ->where('bcb.period_date', $date)
            ->where('ca.category', 'BENEVOLENT_FUND')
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
