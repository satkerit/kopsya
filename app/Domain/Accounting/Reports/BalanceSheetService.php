<?php

declare(strict_types=1);

namespace App\Domain\Accounting\Reports;

use App\Domain\Accounting\Dto\ReportLine;
use Illuminate\Support\Facades\DB;

/**
 * Balance Sheet (Neraca) per PSAK 401.
 *
 * Presents assets, liabilities, temporary syirkah funds, and equity from the
 * latest branch COA balance snapshot. Contra-accounts (CKPN, accumulated
 * depreciation, etc.) net against their parent category. In consolidated mode,
 * RAK inter-branch balances are eliminated.
 *
 * The whole report is produced from a single aggregate query so the report
 * dashboard stays inside the TASK-703 performance budget.
 */
final class BalanceSheetService
{
    /** @var array<string, string> */
    private const SECTION_TITLES = [
        'ASSET' => 'AKTIVA',
        'LIABILITY' => 'LIABILITAS',
        'TEMPORARY_SYIRKAH' => 'DANA SYIRKAH TEMPORER',
        'EQUITY' => 'EKUITAS',
    ];

    /**
     * Generate the balance sheet from the latest available snapshot.
     *
     * @param  int|null  $branchId  Single branch filter (null for all branches)
     * @param  bool  $consolidated  If true, aggregate all branches and eliminate RAK
     * @return array{assets: string, liabilities: string, dst: string, equity: string, total_liabilities_equity: string, balanced: bool, lines: array<int, ReportLine>}
     */
    public function generate(?int $branchId = null, bool $consolidated = false): array
    {
        $accounts = DB::table('coa_accounts as ca')
            ->leftJoin('branch_coa_balances as bcb', function ($join) use ($branchId, $consolidated): void {
                $join->on('bcb.coa_id', '=', 'ca.id');

                if ($consolidated) {
                    $join->whereRaw('bcb.period_date = (SELECT MAX(b2.period_date) FROM branch_coa_balances b2)');
                } else {
                    $join->where('bcb.branch_id', '=', $branchId)
                        ->whereRaw('bcb.period_date = (SELECT MAX(b2.period_date) FROM branch_coa_balances b2 WHERE b2.branch_id = ?)', [$branchId]);
                }
            })
            ->select(
                'ca.code',
                'ca.name',
                'ca.category',
                'ca.normal_balance',
                'ca.is_header',
                'ca.is_rak',
                DB::raw('COALESCE(SUM(bcb.closing_balance), 0) as balance')
            )
            ->groupBy('ca.id', 'ca.code', 'ca.name', 'ca.category', 'ca.normal_balance', 'ca.is_header', 'ca.is_rak')
            ->orderBy('ca.code')
            ->get();

        $totals = array_fill_keys(array_keys(self::SECTION_TITLES), '0.00');
        $details = array_fill_keys(array_keys(self::SECTION_TITLES), []);

        foreach ($accounts as $account) {
            if ($account->is_header || ! isset($totals[$account->category])) {
                continue;
            }
            if ($consolidated && $account->is_rak) {
                continue;
            }

            $amount = $this->signedBalance($account);
            $totals[$account->category] = bcadd($totals[$account->category], $amount, 2);
            $details[$account->category][] = new ReportLine($account->code, $account->name, $amount, 1, false, 'DETAIL');
        }

        $totalLiabilitiesEquity = bcadd(bcadd($totals['LIABILITY'], $totals['TEMPORARY_SYIRKAH'], 2), $totals['EQUITY'], 2);

        return [
            'assets' => $totals['ASSET'],
            'liabilities' => $totals['LIABILITY'],
            'dst' => $totals['TEMPORARY_SYIRKAH'],
            'equity' => $totals['EQUITY'],
            'total_liabilities_equity' => $totalLiabilitiesEquity,
            'balanced' => bccomp($totals['ASSET'], $totalLiabilitiesEquity, 2) === 0,
            'lines' => $this->buildLines($totals, $details),
        ];
    }

    /**
     * @param  array<string, string>  $totals
     * @param  array<string, list<ReportLine>>  $details
     * @return array<int, ReportLine>
     */
    private function buildLines(array $totals, array $details): array
    {
        $lines = [];

        foreach (self::SECTION_TITLES as $category => $title) {
            $lines[] = new ReportLine('', $title, '0.00', 0, true, 'HEADER');
            foreach ($details[$category] as $line) {
                $lines[] = $line;
            }
            $lines[] = new ReportLine('', 'JUMLAH '.$title, $totals[$category], 0, true, 'TOTAL');
        }

        $lines[] = new ReportLine('', 'JUMLAH LIABILITAS, DST, DAN EKUITAS', bcadd(bcadd($totals['LIABILITY'], $totals['TEMPORARY_SYIRKAH'], 2), $totals['EQUITY'], 2), 0, true, 'GRAND_TOTAL');

        return $lines;
    }

    /**
     * Balances are stored signed to the account's normal balance. Present each
     * amount against its category: a credit-normal account inside the ASSET
     * category (CKPN, accumulated depreciation) is a contra and is negated.
     */
    private function signedBalance(object $account): string
    {
        $balance = bcadd((string) $account->balance, '0', 2);

        if ($account->category === 'ASSET' && $account->normal_balance === 'CREDIT') {
            return bcmul($balance, '-1', 2);
        }

        return $balance;
    }
}
