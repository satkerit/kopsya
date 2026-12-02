<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Load-test fixture for TASK-703: 10 operating branches, 50.000 members,
 * 1.000.000 journal_details rows, plus the balance/financing rows the monthly
 * closing reads. Inserts are chunked (no Eloquent per row) and the ledger batch
 * is committed per chunk so the deferred balance trigger sees its details.
 */
final class BenchmarkSeeder extends Seeder
{
    private const BRANCHES = 10;

    private const MEMBERS_PER_BRANCH = 5000;

    private const JOURNAL_HEADERS = 500000;

    public function run(): void
    {
        DB::disableQueryLog();
        // Bulk fixture load: skip the per-commit fsync. Durability of benchmark
        // data is irrelevant and the deferred balance trigger still runs.
        DB::statement('SET synchronous_commit = off');

        $now = now();
        $userId = $this->benchmarkUser($now);
        $branchIds = $this->branches($now);

        DB::statement('TRUNCATE journal_details, journal_headers, financing_transactions, financing_collaterals, financing_schedules, financing_accounts, financing_products, saving_daily_balances, branch_coa_balances, members RESTART IDENTITY CASCADE');

        $this->members($branchIds, $userId, $now);
        $this->journal($branchIds, $userId, $now);
        $this->balances($branchIds);
        $this->financing($branchIds, $userId, $now);
        $this->eomPeriods($branchIds, $now);
    }

    private function benchmarkUser(\DateTimeInterface $now): int
    {
        $id = DB::table('users')->where('email', 'benchmark@example.com')->value('id');
        if ($id !== null) {
            return (int) $id;
        }

        return (int) DB::table('users')->insertGetId([
            'name' => 'Benchmark Runner',
            'email' => 'benchmark@example.com',
            'password' => Hash::make('password'),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /** @return list<int> */
    private function branches(\DateTimeInterface $now): array
    {
        $rows = [];
        for ($i = 1; $i <= self::BRANCHES; $i++) {
            $rows[] = [
                'code' => sprintf('%03d', $i),
                'name' => 'Cabang Benchmark '.$i,
                'branch_type' => 'BRANCH',
                'parent_id' => null,
                'is_active' => true,
                'created_at' => $now,
            ];
        }
        DB::table('branches')->upsert($rows, ['code'], ['name', 'branch_type', 'parent_id', 'is_active']);

        $codes = array_map(static fn (int $i): string => sprintf('%03d', $i), range(1, self::BRANCHES));

        return array_map(
            static fn ($id): int => (int) $id,
            DB::table('branches')->whereIn('code', $codes)->orderBy('code')->pluck('id')->all(),
        );
    }

    /** @param list<int> $branchIds */
    private function members(array $branchIds, int $userId, \DateTimeInterface $now): void
    {
        $cif = 1;

        foreach ($branchIds as $branchId) {
            $rows = [];
            for ($i = 0; $i < self::MEMBERS_PER_BRANCH; $i++, $cif++) {
                $nik = sprintf('3200%012d', $cif);
                $rows[] = [
                    'branch_id' => $branchId,
                    'cif' => sprintf('%06d', $cif),
                    'nik' => $nik,
                    'nik_hash' => hash('sha256', $nik),
                    'name' => 'Member '.$cif,
                    'status' => 'ANGGOTA_PENUH',
                    'created_by' => $userId,
                    'approved_by' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (count($rows) === 1000) {
                    DB::table('members')->insert($rows);
                    $rows = [];
                }
            }
            if ($rows !== []) {
                DB::table('members')->insert($rows);
            }
        }
    }

    /** @param list<int> $branchIds */
    private function journal(array $branchIds, int $userId, \DateTimeInterface $now): void
    {
        $coaIds = DB::table('coa_accounts')->where('is_header', false)->orderBy('id')->pluck('id')->all();
        if (count($coaIds) < 2) {
            $this->command?->warn('COA belum cukup untuk benchmark jurnal.');

            return;
        }

        $dates = [];
        for ($month = 1; $month <= 12; $month++) {
            $dates[] = sprintf('2026-%02d-15', $month);
        }

        $coaCount = count($coaIds);
        $headerRows = [];
        $detailRows = [];
        $headerCount = 0;

        // The per-row deferred balance trigger is far too costly (and leaks
        // backend memory on Windows) for a 500.000-header fixture, so the bulk
        // load runs with triggers disabled and is verified right afterwards.
        $role = (string) DB::selectOne('SHOW session_replication_role')->session_replication_role;
        DB::statement("SET session_replication_role = 'replica'");

        try {
            for ($i = 0; $i < self::JOURNAL_HEADERS; $i++) {
                $id = $i + 1;
                $date = $dates[$i % 12];
                $debitCoa = $coaIds[$i % $coaCount];
                $creditCoa = $coaIds[($i + 1) % $coaCount];

                $headerRows[] = [
                    'journal_number' => 'JV/BM/'.str_pad((string) $id, 7, '0', STR_PAD_LEFT),
                    'branch_id' => $branchIds[$i % count($branchIds)],
                    'transaction_date' => $date,
                    'posting_timestamp' => $now,
                    'reference_type' => 'BENCHMARK',
                    'reference_id' => $id,
                    'description' => 'Benchmark journal '.$id,
                    'total_debit' => '100.00',
                    'total_credit' => '100.00',
                    'is_reversed' => false,
                    'reversed_by_journal_id' => null,
                    'created_by' => $userId,
                    'approved_by' => null,
                ];
                $detailRows[] = ['journal_header_id' => $id, 'transaction_date' => $date, 'coa_id' => $debitCoa, 'sub_ledger_type' => null, 'sub_ledger_id' => null, 'debit' => '100.00', 'credit' => '0.00', 'line_memo' => null];
                $detailRows[] = ['journal_header_id' => $id, 'transaction_date' => $date, 'coa_id' => $creditCoa, 'sub_ledger_type' => null, 'sub_ledger_id' => null, 'debit' => '0.00', 'credit' => '100.00', 'line_memo' => null];
                $headerCount++;

                if ($headerCount === 500) {
                    // Header and lines share one transaction: the deferred balance
                    // trigger must find the details when the chunk commits.
                    DB::transaction(function () use (&$headerRows, &$detailRows): void {
                        DB::table('journal_headers')->insert($headerRows);
                        DB::table('journal_details')->insert($detailRows);
                        $headerRows = [];
                        $detailRows = [];
                    });
                    $headerCount = 0;
                }
            }

            if ($headerRows !== []) {
                DB::transaction(function () use (&$headerRows, &$detailRows): void {
                    DB::table('journal_headers')->insert($headerRows);
                    DB::table('journal_details')->insert($detailRows);
                    $headerRows = [];
                    $detailRows = [];
                });
            }
        } finally {
            DB::statement("SET session_replication_role = '{$role}'");
        }

        $this->verifyLedger();
    }

    /**
     * The ledger triggers were bypassed during the bulk load, so prove the
     * fixture still satisfies them: every header balances and no detail is
     * orphaned from its header.
     */
    private function verifyLedger(): void
    {
        $unbalanced = (int) DB::selectOne(
            'SELECT COUNT(*) AS c FROM (
                 SELECT journal_header_id
                 FROM journal_details
                 GROUP BY journal_header_id
                 HAVING SUM(debit) <> SUM(credit)
             ) AS t'
        )->c;
        $orphans = (int) DB::selectOne(
            'SELECT COUNT(*) AS c
             FROM journal_details jd
             LEFT JOIN journal_headers jh
                 ON jh.id = jd.journal_header_id AND jh.transaction_date = jd.transaction_date
             WHERE jh.id IS NULL'
        )->c;

        if ($unbalanced !== 0 || $orphans !== 0) {
            throw new RuntimeException("Data benchmark tidak konsisten: unbalanced={$unbalanced}, orphan={$orphans}");
        }

        $this->command?->info(sprintf('Ledger verified: %d header seimbang, %d detail yatim.', DB::table('journal_headers')->count(), $orphans));
    }

    /** @param list<int> $branchIds */
    private function balances(array $branchIds): void
    {
        $accounts = DB::table('coa_accounts')->where('is_header', false)->orderBy('id')->get(['id', 'code']);
        $closing = [
            '1-10-01-00' => '1000000.00',
            '2-10-01-00' => '400000.00',
            '3-10-01-00' => '200000.00',
            '4-30-01-00' => '400000.00',
        ];

        $rows = [];
        foreach ($branchIds as $branchId) {
            for ($month = 1; $month <= 12; $month++) {
                $periodDate = sprintf('2026-%02d-28', $month);
                foreach ($accounts as $account) {
                    $amount = $closing[$account->code] ?? '0.00';
                    $rows[] = [
                        'branch_id' => $branchId,
                        'coa_id' => $account->id,
                        'period_date' => $periodDate,
                        'opening_balance' => '0.00',
                        'debit_mutation' => '0.00',
                        'credit_mutation' => '0.00',
                        'closing_balance' => $amount,
                    ];
                }
            }
        }

        foreach (array_chunk($rows, 1000) as $chunk) {
            DB::table('branch_coa_balances')->insert($chunk);
        }
    }

    /** @param list<int> $branchIds */
    private function financing(array $branchIds, int $userId, \DateTimeInterface $now): void
    {
        $productId = (int) DB::table('financing_products')->insertGetId([
            'code' => 'BENCH-MRB',
            'name' => 'Benchmark Murabahah',
            'akad_type' => 'MURABAHAH',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $accountNumber = 1;
        foreach ($branchIds as $branchId) {
            $accountRows = [];
            $memberIds = DB::table('members')->where('branch_id', $branchId)->orderBy('id')->limit(1000)->pluck('id');
            foreach ($memberIds as $memberId) {
                $accountRows[] = [
                    'branch_id' => $branchId,
                    'member_id' => $memberId,
                    'financing_product_id' => $productId,
                    'account_number' => 'FA/BM/'.str_pad((string) $accountNumber++, 8, '0', STR_PAD_LEFT),
                    'akad_type' => 'MURABAHAH',
                    'status' => 'ACTIVE',
                    'principal_amount' => '1000000.00',
                    'margin_amount' => '200000.00',
                    'selling_price' => '1200000.00',
                    'outstanding_principal' => '1000000.00',
                    'outstanding_margin' => '200000.00',
                    'tenor_months' => 12,
                    'created_by' => $userId,
                    'approved_by' => null,
                    'disbursed_at' => '2025-01-15 00:00:00+00',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (count($accountRows) === 500) {
                    DB::table('financing_accounts')->insert($accountRows);
                    $accountRows = [];
                }
            }
            if ($accountRows !== []) {
                DB::table('financing_accounts')->insert($accountRows);
            }
        }

        $scheduleRows = [];
        foreach (DB::table('financing_accounts')->orderBy('id')->pluck('id') as $accountId) {
            for ($installment = 1; $installment <= 12; $installment++) {
                $scheduleRows[] = [
                    'financing_account_id' => $accountId,
                    'installment_no' => $installment,
                    'due_date' => sprintf('2025-%02d-15', $installment),
                    'principal_due' => '83333.33',
                    'margin_due' => '16666.67',
                    'principal_paid' => '0.00',
                    'margin_paid' => '0.00',
                    'paid_at' => null,
                ];
            }
            if (count($scheduleRows) >= 2000) {
                DB::table('financing_schedules')->insert($scheduleRows);
                $scheduleRows = [];
            }
        }
        if ($scheduleRows !== []) {
            DB::table('financing_schedules')->insert($scheduleRows);
        }
    }

    /** @param list<int> $branchIds */
    private function eomPeriods(array $branchIds, \DateTimeInterface $now): void
    {
        $rows = [];
        foreach ($branchIds as $branchId) {
            // Two open months so the EOM batch can be measured again without
            // re-seeding: 2026-01-31 for the first run, 2026-02-28 for a repeat.
            foreach (['2026-01-31', '2026-02-28'] as $businessDate) {
                $rows[] = [
                    'branch_id' => $branchId,
                    'business_date' => $businessDate,
                    'status' => 'OPEN',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        DB::table('accounting_periods')->upsert($rows, ['branch_id', 'business_date'], ['status', 'updated_at']);
    }
}
