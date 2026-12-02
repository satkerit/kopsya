<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Accounting\Reports\BalanceSheetService;
use App\Domain\Closing\CkpnProvisionService;
use App\Domain\Closing\ProfitDistributionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * TASK-703 query profiler. Run it against the database loaded by
 * BenchmarkSeeder; it measures the consolidated balance sheet and the EOM
 * batch, and prints the EXPLAIN plans used to justify index changes.
 */
final class BenchmarkProfileCommand extends Command
{
    protected $signature = 'benchmark:profile {--date=2026-01-31} {--gross=100000.00} {--branch=003}';

    protected $description = 'Measure report and EOM performance on the benchmark dataset (TASK-703)';

    public function handle(
        BalanceSheetService $balanceSheet,
        CkpnProvisionService $ckpn,
        ProfitDistributionService $profit,
    ): int {
        $date = (string) $this->option('date');
        $gross = (string) $this->option('gross');
        $branchIds = DB::table('branches')
            ->whereIn('code', array_map(static fn (int $i): string => sprintf('%03d', $i), range(1, 10)))
            ->orderBy('code')
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
        $actorId = (int) DB::table('users')->where('email', 'benchmark@example.com')->value('id');
        $singleBranchId = (int) (DB::table('branches')->where('code', (string) $this->option('branch'))->value('id') ?? ($branchIds[0] ?? 0));

        if ($branchIds === [] || $actorId === 0) {
            $this->error('Dataset benchmark belum ada. Jalankan BenchmarkSeeder lebih dulu.');

            return self::FAILURE;
        }

        $period = DB::table('accounting_periods')
            ->where('branch_id', $branchIds[0])
            ->whereDate('business_date', $date)
            ->where('status', 'OPEN')
            ->exists();
        if (! $period) {
            $this->error("Periode OPEN {$date} tidak ditemukan; EOM akan ditolak period lock.");

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Dataset: %d cabang, %d anggota, %d header, %d detail, %d saldo, %d rekening pembiayaan.',
            count($branchIds),
            DB::table('members')->count(),
            DB::table('journal_headers')->count(),
            DB::table('journal_details')->count(),
            DB::table('branch_coa_balances')->count(),
            DB::table('financing_accounts')->count(),
        ));

        $queries = 0;
        DB::listen(function () use (&$queries): void {
            $queries++;
        });
        $measure = function (callable $callback) use (&$queries): array {
            $queries = 0;
            $start = hrtime(true);
            $callback();

            return [(hrtime(true) - $start) / 1e6, $queries];
        };

        $this->newLine();
        $this->info('Laporan (target < 500 ms, satu query per laporan)');
        [$consolidatedMs, $consolidatedQueries] = $measure(fn () => $balanceSheet->generate(null, true));
        [$branchMs, $branchQueries] = $measure(fn () => $balanceSheet->generate($singleBranchId));
        $this->table(['Laporan', 'ms', 'Query'], [
            ['Neraca konsolidasi (10 cabang)', number_format($consolidatedMs, 2), $consolidatedQueries],
            ["Neraca per cabang {$singleBranchId}", number_format($branchMs, 2), $branchQueries],
        ]);

        $this->newLine();
        $this->info("EOM {$date} (target < 30 detik)");
        $rows = [];
        $totalMs = 0.0;
        $totalQueries = 0;
        foreach ($branchIds as $branchId) {
            try {
                [$ckpnMs, $ckpnQueries] = $measure(fn () => $ckpn->calculateAndPostCkpn((int) date('Y', strtotime($date)), (int) date('n', strtotime($date)), $branchId, $actorId));
                [$profitMs, $profitQueries] = $measure(fn () => $profit->distribute($branchId, date('Ym', strtotime($date)), $gross, $date, $actorId));
            } catch (Throwable $exception) {
                $this->error("Cabang {$branchId} gagal: {$exception->getMessage()}");

                return self::FAILURE;
            }

            $rows[] = [$branchId, number_format($ckpnMs, 2), $ckpnQueries, number_format($profitMs, 2), $profitQueries];
            $totalMs += $ckpnMs + $profitMs;
            $totalQueries += $ckpnQueries + $profitQueries;
        }
        $this->table(['Cabang', 'CKPN ms', 'Query', 'Bagi hasil ms', 'Query'], $rows);
        $this->line(sprintf('TOTAL EOM: %.2f ms, %d query', $totalMs, $totalQueries));

        $this->newLine();
        $this->info('EXPLAIN ANALYZE — neraca konsolidasi');
        $this->printPlan(
            'SELECT ca.category, ca.normal_balance, ca.is_rak, COALESCE(SUM(bcb.closing_balance), 0) as amount '
            .'FROM coa_accounts ca LEFT JOIN branch_coa_balances bcb ON bcb.coa_id = ca.id '
            .'GROUP BY ca.category, ca.normal_balance, ca.is_rak',
            [],
        );

        $this->newLine();
        $this->info('EXPLAIN ANALYZE — detail jurnal per header (index lookup)');
        $detail = DB::table('journal_details')->select(['journal_header_id', 'transaction_date'])->first();
        if ($detail !== null) {
            $this->printPlan(
                'SELECT * FROM journal_details WHERE journal_header_id = ? AND transaction_date = ? ORDER BY id',
                [$detail->journal_header_id, $detail->transaction_date],
            );
        }

        return $totalMs < 30_000 ? self::SUCCESS : self::FAILURE;
    }

    /** @param list<int|string> $bindings */
    private function printPlan(string $sql, array $bindings): void
    {
        foreach (DB::select('EXPLAIN (ANALYZE, BUFFERS) '.$sql, $bindings) as $row) {
            $this->line((string) $row->{'QUERY PLAN'});
        }
    }
}
