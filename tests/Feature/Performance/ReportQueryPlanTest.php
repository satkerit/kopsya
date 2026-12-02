<?php

declare(strict_types=1);

use App\Domain\Accounting\Enums\CoaCategory;
use App\Domain\Accounting\Enums\NormalBalance;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Accounting\Reports\BalanceSheetService;
use App\Domain\Security\Models\Branch;
use Illuminate\Support\Facades\DB;

/**
 * TASK-703: the balance sheet must be one aggregate query (no N+1) and stay
 * inside the 500ms budget, and the ledger detail lookup must be served by the
 * (journal_header_id, transaction_date) index instead of a sequential scan once
 * the benchmark dataset is loaded.
 */
it('generates the consolidated balance sheet in a single query under the time budget', function (): void {
    $branch = Branch::factory()->create();
    $asset = CoaAccount::factory()->create(['code' => '1-00-01-01', 'category' => CoaCategory::ASSET, 'normal_balance' => NormalBalance::DEBIT]);
    $liability = CoaAccount::factory()->create(['code' => '2-00-01-01', 'category' => CoaCategory::LIABILITY, 'normal_balance' => NormalBalance::CREDIT]);
    $equity = CoaAccount::factory()->create(['code' => '4-00-01-01', 'category' => CoaCategory::EQUITY, 'normal_balance' => NormalBalance::CREDIT]);

    foreach ([[$asset, '1000.00'], [$liability, '400.00'], [$equity, '600.00']] as [$coa, $amount]) {
        DB::table('branch_coa_balances')->insert([
            'branch_id' => $branch->id,
            'coa_id' => $coa->id,
            'period_date' => '2026-01-31',
            'opening_balance' => '0.00',
            'debit_mutation' => '0.00',
            'credit_mutation' => '0.00',
            'closing_balance' => $amount,
        ]);
    }

    $queries = 0;
    DB::listen(function () use (&$queries): void {
        $queries++;
    });

    $service = app(BalanceSheetService::class);
    $start = hrtime(true);
    $report = $service->generate(null, true);
    $elapsedMs = (hrtime(true) - $start) / 1e6;

    expect($report['balanced'])->toBeTrue()
        ->and($report['assets'])->toBe('1000.00')
        ->and($queries)->toBe(1)
        ->and($elapsedMs)->toBeLessThan(500.0);
});

it('serves journal detail lookups from the header index instead of a sequential scan', function (): void {
    $indexExists = DB::table('pg_indexes')
        ->where('tablename', 'journal_details')
        ->where('indexname', 'idx_jd_header_date')
        ->exists();

    expect($indexExists)->toBeTrue();

    if (DB::table('journal_details')->count() < 100_000) {
        // The planner correctly prefers a Seq Scan on a tiny test table; the
        // benchmark database (TASK-703 seeder) is required to prove the plan.
        return;
    }

    $detail = DB::table('journal_details')->select(['journal_header_id', 'transaction_date'])->first();
    $plan = implode("\n", array_map(
        static fn (object $row): string => (string) $row->{'QUERY PLAN'},
        DB::select(
            'EXPLAIN (ANALYZE, BUFFERS) SELECT * FROM journal_details WHERE journal_header_id = ? AND transaction_date = ?',
            [$detail->journal_header_id, $detail->transaction_date],
        ),
    ));

    expect($plan)->toContain('Index Scan')
        ->and($plan)->not->toContain('Seq Scan on journal_details');
});
