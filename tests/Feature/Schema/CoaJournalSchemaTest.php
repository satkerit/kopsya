<?php

declare(strict_types=1);

use App\Domain\Accounting\Enums\CoaCategory;
use App\Domain\Accounting\Enums\NormalBalance;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Security\Models\Branch;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Builds a valid journal_headers row (balanced, maker-only) for raw inserts.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function journalHeaderRow(int $branchId, int $userId, array $overrides = []): array
{
    return array_merge([
        'journal_number' => 'JV/2026/'.fake()->unique()->numerify('######'),
        'branch_id' => $branchId,
        'transaction_date' => '2026-06-15',
        'reference_type' => 'SAVING_DEPOSIT',
        'reference_id' => 1,
        'description' => 'Setoran simpanan wadiah',
        'total_debit' => '100.00',
        'total_credit' => '100.00',
        'created_by' => $userId,
        'approved_by' => null,
    ], $overrides);
}

it('casts the account classification to enums', function (): void {
    $account = CoaAccount::factory()->create([
        'category' => CoaCategory::BENEVOLENT_FUND,
        'normal_balance' => NormalBalance::CREDIT,
    ]);

    expect($account->category)->toBe(CoaCategory::BENEVOLENT_FUND)
        ->and($account->normal_balance)->toBe(NormalBalance::CREDIT)
        ->and($account->created_at)->not->toBeNull();
});

it('rejects a category outside the allowed set', function (): void {
    expect(fn () => DB::table('coa_accounts')->insert([
        'code' => '9-99-99-99',
        'name' => 'Akun Tidak Valid',
        'category' => 'UNKNOWN',
        'normal_balance' => 'DEBIT',
        'is_header' => false,
        'is_rak' => false,
    ]))->toThrow(QueryException::class);
});

it('rejects a normal balance outside the allowed set', function (): void {
    expect(fn () => DB::table('coa_accounts')->insert([
        'code' => '9-98-98-98',
        'name' => 'Akun Tidak Valid',
        'category' => 'ASSET',
        'normal_balance' => 'BOTH',
        'is_header' => false,
        'is_rak' => false,
    ]))->toThrow(QueryException::class);
});

it('routes a header into its yearly partition', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    $number = 'JV/2026/000001';

    DB::table('journal_headers')->insert(journalHeaderRow($branch->getKey(), $user->getKey(), [
        'journal_number' => $number,
    ]));

    $partition = DB::selectOne(
        'SELECT tableoid::regclass::text AS partition FROM journal_headers WHERE journal_number = ?',
        [$number],
    )->partition;

    expect($partition)->toBe('journal_headers_2026');
});

it('creates partitions for a future year on demand', function (): void {
    DB::statement('SELECT fn_ensure_yearly_partitions(2028)');

    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    $number = 'JV/2028/000001';

    DB::table('journal_headers')->insert(journalHeaderRow($branch->getKey(), $user->getKey(), [
        'journal_number' => $number,
        'transaction_date' => '2028-01-05',
    ]));

    $partition = DB::selectOne(
        'SELECT tableoid::regclass::text AS partition FROM journal_headers WHERE journal_number = ?',
        [$number],
    )->partition;

    expect($partition)->toBe('journal_headers_2028');
});

it('rejects an unbalanced header', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();

    expect(fn () => DB::table('journal_headers')->insert(journalHeaderRow($branch->getKey(), $user->getKey(), [
        'total_debit' => '100.00',
        'total_credit' => '90.00',
    ])))->toThrow(QueryException::class);
});

it('rejects a maker who approves their own journal', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();

    expect(fn () => DB::table('journal_headers')->insert(journalHeaderRow($branch->getKey(), $user->getKey(), [
        'approved_by' => $user->getKey(),
    ])))->toThrow(QueryException::class);
});

it('rejects a detail line touching both debit and credit', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    $account = CoaAccount::factory()->create();

    DB::table('journal_headers')->insert(journalHeaderRow($branch->getKey(), $user->getKey(), [
        'journal_number' => 'JV/2026/000099',
    ]));

    $headerId = DB::table('journal_headers')
        ->where('journal_number', 'JV/2026/000099')
        ->value('id');

    expect(fn () => DB::table('journal_details')->insert([
        'journal_header_id' => $headerId,
        'transaction_date' => '2026-06-15',
        'coa_id' => $account->getKey(),
        'debit' => '50.00',
        'credit' => '50.00',
    ]))->toThrow(QueryException::class);
});

it('rejects a nisbah pair that does not sum to one hundred', function (): void {
    $branch = Branch::factory()->create();

    expect(fn () => DB::table('saving_daily_balances')->insert([
        'saving_account_id' => 1,
        'branch_id' => $branch->getKey(),
        'product_id' => 1,
        'balance_date' => '2026-03-31',
        'eod_balance' => '1000000.00',
        'nisbah_member' => '60.00',
        'nisbah_coop' => '30.00',
    ]))->toThrow(QueryException::class);
});

it('accepts a wadiah snapshot without a nisbah', function (): void {
    $branch = Branch::factory()->create();

    $inserted = DB::table('saving_daily_balances')->insert([
        'saving_account_id' => 2,
        'branch_id' => $branch->getKey(),
        'product_id' => 2,
        'balance_date' => '2026-03-31',
        'eod_balance' => '2500000.00',
        'nisbah_member' => null,
        'nisbah_coop' => null,
    ]);

    expect($inserted)->toBeTrue();
});
