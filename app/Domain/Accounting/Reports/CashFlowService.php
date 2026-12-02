<?php

declare(strict_types=1);

namespace App\Domain\Accounting\Reports;

use App\Domain\Accounting\Dto\ReportLine;
use Illuminate\Support\Facades\DB;

final class CashFlowService
{
    /**
     * Generate Cash Flow Statement (Laporan Arus Kas) using Indirect Method.
     * PSAK 401 compliant structure with Operating, Investing, and Financing activities.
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

        // Get net income from Income Statement period
        $netIncome = $this->getNetIncome($branchId, $fromDate, $toDate, $consolidated);

        // Calculate movements by activity category
        $operatingAdjustments = $this->getOperatingAdjustments($branchId, $fromDate, $toDate, $consolidated);
        $investingActivities = $this->getInvestingActivities($branchId, $fromDate, $toDate, $consolidated);
        $financingActivities = $this->getFinancingActivities($branchId, $fromDate, $toDate, $consolidated);

        $operatingTotal = bcadd($netIncome, $operatingAdjustments, 2);
        $netCashFlow = bcadd(bcadd($operatingTotal, $investingActivities, 2), $financingActivities, 2);

        $lines = collect();

        // Operating Activities Section
        $lines->push(new ReportLine('', 'ARUS KAS DARI AKTIVITAS OPERASI', '0.00', 0, false, 'header'));
        $lines->push(new ReportLine('', 'Sisa Hasil Usaha (SHU)', $netIncome, 0, false, 'detail'));
        $lines->push(new ReportLine('', 'Penyesuaian:', '0.00', 0, false, 'subheader'));
        $lines->push(new ReportLine('', '  Perubahan piutang & pembiayaan', $this->getReceivablesChange($branchId, $fromDate, $toDate, $consolidated), 0, false, 'detail'));
        $lines->push(new ReportLine('', '  Perubahan CKPN', $this->getCkpnChange($branchId, $fromDate, $toDate, $consolidated), 0, false, 'detail'));
        $lines->push(new ReportLine('', '  Perubahan persediaan', $this->getInventoryChange($branchId, $fromDate, $toDate, $consolidated), 0, false, 'detail'));
        $lines->push(new ReportLine('', '  Perubahan kewajiban jangka pendek', $this->getLiabilitiesChange($branchId, $fromDate, $toDate, $consolidated), 0, false, 'detail'));
        $lines->push(new ReportLine('', 'Kas Neto dari Aktivitas Operasi', $operatingTotal, 0, false, 'subtotal'));

        // Investing Activities Section
        $lines->push(new ReportLine('', 'ARUS KAS DARI AKTIVITAS INVESTASI', '0.00', 0, false, 'header'));
        $lines->push(new ReportLine('', 'Penambahan pembiayaan Mudharabah/Musyarakah', $this->getInvestmentFinancingChange($branchId, $fromDate, $toDate, $consolidated), 0, false, 'detail'));
        $lines->push(new ReportLine('', 'Penambahan aset tetap & Ijarah', $this->getFixedAssetsChange($branchId, $fromDate, $toDate, $consolidated), 0, false, 'detail'));
        $lines->push(new ReportLine('', 'Kas Neto dari Aktivitas Investasi', $investingActivities, 0, false, 'subtotal'));

        // Financing Activities Section
        $lines->push(new ReportLine('', 'ARUS KAS DARI AKTIVITAS PENDANAAN', '0.00', 0, false, 'header'));
        $lines->push(new ReportLine('', 'Penerimaan simpanan (Wadiah & Mudharabah)', $this->getSavingsChange($branchId, $fromDate, $toDate, $consolidated), 0, false, 'detail'));
        $lines->push(new ReportLine('', 'Penerimaan simpanan pokok & wajib', $this->getEquityChange($branchId, $fromDate, $toDate, $consolidated), 0, false, 'detail'));
        $lines->push(new ReportLine('', 'Kas Neto dari Aktivitas Pendanaan', $financingActivities, 0, false, 'subtotal'));

        // Net Change
        $lines->push(new ReportLine('', 'KENAIKAN (PENURUNAN) NETO KAS', $netCashFlow, 0, false, 'total'));

        // Cash Reconciliation
        $beginCash = $this->getCashBalance($branchId, $fromDate, $consolidated, true);
        $endCash = $this->getCashBalance($branchId, $toDate, $consolidated, false);
        $lines->push(new ReportLine('', 'Kas dan Setara Kas Awal Periode', $beginCash, 0, false, 'detail'));
        $lines->push(new ReportLine('', 'Kas dan Setara Kas Akhir Periode', $endCash, 0, false, 'total'));

        return ['lines' => $lines->all()];
    }

    private function getNetIncome(int $branchId, string $fromDate, string $toDate, bool $consolidated): string
    {
        $revenue = $this->sumCategory('REVENUE', $branchId, $fromDate, $toDate, $consolidated);
        $expense = $this->sumCategory('EXPENSE', $branchId, $fromDate, $toDate, $consolidated);

        return bcsub($revenue, bcmul($expense, '-1', 2), 2);
    }

    private function getOperatingAdjustments(int $branchId, string $fromDate, string $toDate, bool $consolidated): string
    {
        $receivables = $this->getReceivablesChange($branchId, $fromDate, $toDate, $consolidated);
        $ckpn = $this->getCkpnChange($branchId, $fromDate, $toDate, $consolidated);
        $inventory = $this->getInventoryChange($branchId, $fromDate, $toDate, $consolidated);
        $liabilities = $this->getLiabilitiesChange($branchId, $fromDate, $toDate, $consolidated);

        return bcadd(bcadd(bcadd($receivables, $ckpn, 2), $inventory, 2), $liabilities, 2);
    }

    private function getReceivablesChange(int $branchId, string $fromDate, string $toDate, bool $consolidated): string
    {
        // Negative of asset increase = cash outflow
        return bcmul($this->getMovement($branchId, $fromDate, $toDate, $consolidated, '1-20%'), '-1', 2);
    }

    private function getCkpnChange(int $branchId, string $fromDate, string $toDate, bool $consolidated): string
    {
        // CKPN is contra-asset (credit normal), increase adds back to cash
        return $this->getMovement($branchId, $fromDate, $toDate, $consolidated, '1-39%');
    }

    private function getInventoryChange(int $branchId, string $fromDate, string $toDate, bool $consolidated): string
    {
        return bcmul($this->getMovement($branchId, $fromDate, $toDate, $consolidated, '1-40%'), '-1', 2);
    }

    private function getLiabilitiesChange(int $branchId, string $fromDate, string $toDate, bool $consolidated): string
    {
        // Liability increase = cash inflow (but exclude DST - that's in financing)
        $liabilities = $this->sumCategoryMovement('LIABILITY', $branchId, $fromDate, $toDate, $consolidated);

        return bcmul($liabilities, '-1', 2);
    }

    private function getInvestingActivities(int $branchId, string $fromDate, string $toDate, bool $consolidated): string
    {
        $investment = $this->getInvestmentFinancingChange($branchId, $fromDate, $toDate, $consolidated);
        $fixed = $this->getFixedAssetsChange($branchId, $fromDate, $toDate, $consolidated);

        return bcadd($investment, $fixed, 2);
    }

    private function getInvestmentFinancingChange(int $branchId, string $fromDate, string $toDate, bool $consolidated): string
    {
        // Pembiayaan Mudharabah & Musyarakah (1-30%)
        return bcmul($this->getMovement($branchId, $fromDate, $toDate, $consolidated, '1-30%'), '-1', 2);
    }

    private function getFixedAssetsChange(int $branchId, string $fromDate, string $toDate, bool $consolidated): string
    {
        // This would need specific accounts for fixed assets, using placeholder
        return '0.00';
    }

    private function getFinancingActivities(int $branchId, string $fromDate, string $toDate, bool $consolidated): string
    {
        $savings = $this->getSavingsChange($branchId, $fromDate, $toDate, $consolidated);
        $equity = $this->getEquityChange($branchId, $fromDate, $toDate, $consolidated);

        return bcadd($savings, $equity, 2);
    }

    private function getSavingsChange(int $branchId, string $fromDate, string $toDate, bool $consolidated): string
    {
        // LIABILITY + TEMPORARY_SYIRKAH movements
        $liability = $this->sumCategoryMovement('LIABILITY', $branchId, $fromDate, $toDate, $consolidated);
        $dst = $this->sumCategoryMovement('TEMPORARY_SYIRKAH', $branchId, $fromDate, $toDate, $consolidated);

        return bcmul(bcadd($liability, $dst, 2), '-1', 2);
    }

    private function getEquityChange(int $branchId, string $fromDate, string $toDate, bool $consolidated): string
    {
        return bcmul($this->sumCategoryMovement('EQUITY', $branchId, $fromDate, $toDate, $consolidated), '-1', 2);
    }

    private function getCashBalance(int $branchId, string $date, bool $consolidated, bool $opening): string
    {
        $field = $opening ? 'opening_balance' : 'closing_balance';

        $amount = DB::table('coa_accounts as ca')
            ->join('branch_coa_balances as bcb', 'bcb.coa_id', '=', 'ca.id')
            ->where('bcb.branch_id', $branchId)
            ->where('bcb.period_date', $date)
            ->where('ca.code', 'like', '1-1%') // Cash accounts
            ->when($consolidated, fn ($q) => $q->where('ca.is_rak', false))
            ->selectRaw("COALESCE(SUM(CASE WHEN ca.normal_balance='DEBIT' THEN bcb.{$field} ELSE -bcb.{$field} END), 0) as amount")
            ->value('amount') ?? '0.00';

        return bcadd((string) $amount, '0', 2);
    }

    private function sumCategory(string $category, int $branchId, string $fromDate, string $toDate, bool $consolidated): string
    {
        $amount = DB::table('coa_accounts as ca')
            ->join('branch_coa_balances as bcb', 'bcb.coa_id', '=', 'ca.id')
            ->where('bcb.branch_id', $branchId)
            ->whereBetween('bcb.period_date', [$fromDate, $toDate])
            ->where('ca.category', $category)
            ->when($consolidated, fn ($q) => $q->where('ca.is_rak', false))
            ->selectRaw("COALESCE(SUM(CASE WHEN ca.normal_balance='CREDIT' THEN bcb.closing_balance ELSE -bcb.closing_balance END), 0) as amount")
            ->value('amount') ?? '0.00';

        return bcadd((string) $amount, '0', 2);
    }

    private function sumCategoryMovement(string $category, int $branchId, string $fromDate, string $toDate, bool $consolidated): string
    {
        $amount = DB::table('coa_accounts as ca')
            ->join('branch_coa_balances as bcb', 'bcb.coa_id', '=', 'ca.id')
            ->where('bcb.branch_id', $branchId)
            ->whereBetween('bcb.period_date', [$fromDate, $toDate])
            ->where('ca.category', $category)
            ->when($consolidated, fn ($q) => $q->where('ca.is_rak', false))
            ->selectRaw("COALESCE(SUM(CASE WHEN ca.normal_balance='CREDIT' THEN bcb.credit_mutation - bcb.debit_mutation ELSE bcb.debit_mutation - bcb.credit_mutation END), 0) as amount")
            ->value('amount') ?? '0.00';

        return bcadd((string) $amount, '0', 2);
    }

    private function getMovement(int $branchId, string $fromDate, string $toDate, bool $consolidated, string $codeLike): string
    {
        $amount = DB::table('coa_accounts as ca')
            ->join('branch_coa_balances as bcb', 'bcb.coa_id', '=', 'ca.id')
            ->where('bcb.branch_id', $branchId)
            ->whereBetween('bcb.period_date', [$fromDate, $toDate])
            ->where('ca.code', 'like', $codeLike)
            ->when($consolidated, fn ($q) => $q->where('ca.is_rak', false))
            ->selectRaw("COALESCE(SUM(CASE WHEN ca.normal_balance='DEBIT' THEN bcb.debit_mutation - bcb.credit_mutation ELSE bcb.credit_mutation - bcb.debit_mutation END), 0) as amount")
            ->value('amount') ?? '0.00';

        return bcadd((string) $amount, '0', 2);
    }
}
