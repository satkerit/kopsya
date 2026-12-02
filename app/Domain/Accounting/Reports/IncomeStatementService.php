<?php

declare(strict_types=1);

namespace App\Domain\Accounting\Reports;

use App\Domain\Accounting\Dto\ReportLine;
use Illuminate\Support\Facades\DB;

/**
 * Income Statement (Laporan Perhitungan Hasil Usaha) per PSAK 401.
 *
 * Shows operational revenue, operational expenses, and net income (SHU) for a
 * given period. Handles contra-revenue (Hak Bagi Hasil DST) by subtracting it
 * from gross revenue to present net revenue from operations.
 */
final class IncomeStatementService
{
    /**
     * Generate income statement for the specified period.
     *
     * @param  int|null  $branchId  Single branch filter (null for all branches)
     * @param  int|null  $year  Fiscal year (defaults to current year)
     * @param  int|null  $month  Month 1-12 (defaults to current month)
     * @param  bool  $consolidated  If true, aggregate all branches
     * @return array{revenue: string, expense: string, net_income: string, lines: array<int, ReportLine>}
     */
    public function generate(?int $branchId = null, ?int $year = null, ?int $month = null, bool $consolidated = false): array
    {
        $year ??= (int) date('Y');
        $month ??= (int) date('n');

        // Build date range
        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-t', strtotime($startDate));

        // Query journal details for the period
        $transactions = DB::table('journal_details as jd')
            ->join('coa_accounts as ca', 'ca.id', '=', 'jd.coa_id')
            ->join('journal_headers as jh', function ($join): void {
                $join->on('jh.id', '=', 'jd.journal_header_id')
                    ->on('jh.transaction_date', '=', 'jd.transaction_date');
            })
            ->whereBetween('jd.transaction_date', [$startDate, $endDate])
            ->when(! $consolidated, fn ($q) => $q->where('jh.branch_id', $branchId))
            ->whereIn('ca.category', ['REVENUE', 'EXPENSE'])
            ->select(
                'ca.code',
                'ca.name',
                'ca.category',
                'ca.normal_balance',
                DB::raw('COALESCE(SUM(jd.debit), 0) as total_debit'),
                DB::raw('COALESCE(SUM(jd.credit), 0) as total_credit')
            )
            ->groupBy('ca.code', 'ca.name', 'ca.category', 'ca.normal_balance')
            ->orderBy('ca.code')
            ->get();

        // Build report lines
        $lines = collect();

        // === PENDAPATAN OPERASIONAL (REVENUE) ===
        $lines->push(new ReportLine('', 'PENDAPATAN OPERASIONAL', '0.00', 0, true, 'HEADER'));

        $revenueAccounts = $transactions->filter(fn ($t) => $t->category === 'REVENUE');
        $revenueGross = '0.00';
        $contraRevenue = '0.00';

        foreach ($revenueAccounts as $account) {
            $netMovement = $this->calculateNetMovement($account);

            // Check for contra-revenue (5-20-01-00: Hak Bagi Hasil DST - debit normal in revenue category)
            if ($account->normal_balance === 'DEBIT') {
                $contraRevenue = bcadd($contraRevenue, $netMovement, 2);
                continue;
            }

            $lines->push(new ReportLine($account->code, $account->name, $netMovement, 1, false, 'DETAIL'));
            $revenueGross = bcadd($revenueGross, $netMovement, 2);
        }

        // Show gross revenue total
        $lines->push(new ReportLine('', 'Jumlah Pendapatan Bruto', $revenueGross, 1, true, 'SUBTOTAL'));

        // Deduct contra-revenue
        if (bccomp($contraRevenue, '0.00', 2) > 0) {
            $contraAccount = $revenueAccounts->firstWhere('normal_balance', 'DEBIT');
            if ($contraAccount) {
                $lines->push(new ReportLine(
                    $contraAccount->code,
                    'Dikurangi: '.$contraAccount->name,
                    '('.$contraRevenue.')',
                    1,
                    false,
                    'CONTRA'
                ));
            }
        }

        $revenueNet = bcsub($revenueGross, $contraRevenue, 2);
        $lines->push(new ReportLine('', 'PENDAPATAN NETO', $revenueNet, 0, true, 'TOTAL'));
        $lines->push(new ReportLine('', '', '0.00', 0, false, 'SPACER'));

        // === BEBAN OPERASIONAL (EXPENSE) ===
        $lines->push(new ReportLine('', 'BEBAN OPERASIONAL', '0.00', 0, true, 'HEADER'));

        $expenseAccounts = $transactions->filter(fn ($t) => $t->category === 'EXPENSE');
        $expenseTotal = '0.00';

        foreach ($expenseAccounts as $account) {
            $netMovement = $this->calculateNetMovement($account);
            $lines->push(new ReportLine($account->code, $account->name, $netMovement, 1, false, 'DETAIL'));
            $expenseTotal = bcadd($expenseTotal, $netMovement, 2);
        }

        $lines->push(new ReportLine('', 'JUMLAH BEBAN OPERASIONAL', $expenseTotal, 0, true, 'TOTAL'));
        $lines->push(new ReportLine('', '', '0.00', 0, false, 'SPACER'));

        // === SISA HASIL USAHA (SHU) ===
        $shu = bcsub($revenueNet, $expenseTotal, 2);
        $lines->push(new ReportLine('', 'SISA HASIL USAHA (SHU)', $shu, 0, true, 'GRAND_TOTAL'));

        return [
            'revenue' => $revenueNet,
            'expense' => $expenseTotal,
            'net_income' => $shu,
            'lines' => $lines->all(),
        ];
    }

    /**
     * Calculate net movement for an account based on its normal balance.
     * Revenue (credit-normal): credit increases, debit decreases
     * Expense (debit-normal): debit increases, credit decreases
     * Contra-revenue (debit-normal in revenue category): debit increases
     */
    private function calculateNetMovement(object $account): string
    {
        $debit = (string) $account->total_debit;
        $credit = (string) $account->total_credit;

        if ($account->category === 'REVENUE') {
            // Normal revenue: credit-normal, so net = credit - debit
            // Contra-revenue: debit-normal, so net = debit - credit
            if ($account->normal_balance === 'CREDIT') {
                return bcsub($credit, $debit, 2);
            }

            return bcsub($debit, $credit, 2);
        }

        // Expense: debit-normal, so net = debit - credit
        return bcsub($debit, $credit, 2);
    }
}
