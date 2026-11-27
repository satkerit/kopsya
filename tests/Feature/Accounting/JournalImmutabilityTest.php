<?php

declare(strict_types=1);

use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Accounting\Repositories\JournalRepository;
use App\Domain\Security\Models\Branch;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * @return array<string, mixed>
 */
function ledgerHeader(int $branchId, int $userId, string $number = 'JV/2026/100001', string $date = '2026-06-15'): array
{
    return [
        'journal_number' => $number,
        'branch_id' => $branchId,
        'transaction_date' => $date,
        'reference_type' => 'SAVING_DEPOSIT',
        'reference_id' => 1,
        'description' => 'Setoran simpanan mudharabah',
        'total_debit' => '100.00',
        'total_credit' => '100.00',
        'created_by' => $userId,
        'approved_by' => null,
    ];
}

/**
 * @return list<array<string, mixed>>
 */
function ledgerLines(int $headerId, string $date, int $debitCoa, int $creditCoa, string $debit = '100.00', string $credit = '100.00'): array
{
    return [
        ['journal_header_id' => $headerId, 'transaction_date' => $date, 'coa_id' => $debitCoa, 'debit' => $debit, 'credit' => '0.00'],
        ['journal_header_id' => $headerId, 'transaction_date' => $date, 'coa_id' => $creditCoa, 'debit' => '0.00', 'credit' => $credit],
    ];
}

it('rejects an update on a posted journal detail', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    $repository = new JournalRepository;

    $headerId = $repository->createHeader(ledgerHeader($branch->getKey(), $user->getKey()));
    $repository->createDetails(ledgerLines(
        $headerId,
        '2026-06-15',
        CoaAccount::factory()->create()->getKey(),
        CoaAccount::factory()->create()->getKey(),
    ));

    expect(fn () => DB::table('journal_details')
        ->where('journal_header_id', $headerId)
        ->update(['line_memo' => 'diubah']))
        ->toThrow(QueryException::class, 'IMMUTABILITY_VIOLATION');
});

it('rejects a delete on a posted journal detail', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    $repository = new JournalRepository;

    $headerId = $repository->createHeader(ledgerHeader($branch->getKey(), $user->getKey()));
    $repository->createDetails(ledgerLines(
        $headerId,
        '2026-06-15',
        CoaAccount::factory()->create()->getKey(),
        CoaAccount::factory()->create()->getKey(),
    ));

    expect(fn () => DB::table('journal_details')->where('journal_header_id', $headerId)->delete())
        ->toThrow(QueryException::class, 'IMMUTABILITY_VIOLATION');
});

it('rejects deleting a journal header', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    $repository = new JournalRepository;

    $headerId = $repository->createHeader(ledgerHeader($branch->getKey(), $user->getKey()));

    expect(fn () => DB::table('journal_headers')->where('id', $headerId)->delete())
        ->toThrow(QueryException::class, 'IMMUTABILITY_VIOLATION');
});

it('rejects editing immutable header columns', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    $repository = new JournalRepository;

    $headerId = $repository->createHeader(ledgerHeader($branch->getKey(), $user->getKey()));

    expect(fn () => DB::table('journal_headers')->where('id', $headerId)->update(['description' => 'diubah']))
        ->toThrow(QueryException::class, 'IMMUTABILITY_VIOLATION');
});

it('allows the reversal flags to be updated', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    $repository = new JournalRepository;

    $headerId = $repository->createHeader(ledgerHeader($branch->getKey(), $user->getKey()));
    $repository->markReversed($headerId, '2026-06-15', 4242);

    $header = $repository->findHeader($headerId, '2026-06-15');

    expect($header)->not->toBeNull()
        ->and((bool) $header->is_reversed)->toBeTrue()
        ->and((int) $header->reversed_by_journal_id)->toBe(4242);
});

it('fails an unbalanced journal when constraints are checked', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    $repository = new JournalRepository;

    $headerId = $repository->createHeader(ledgerHeader($branch->getKey(), $user->getKey()));
    $repository->createDetails(ledgerLines(
        $headerId,
        '2026-06-15',
        CoaAccount::factory()->create()->getKey(),
        CoaAccount::factory()->create()->getKey(),
        '100.00',
        '80.00',
    ));

    // Flush the deferred balance trigger inside the test transaction.
    expect(fn () => DB::statement('SET CONSTRAINTS ALL IMMEDIATE'))
        ->toThrow(QueryException::class, 'ACCOUNTING_INTEGRITY_ERROR');
});

it('accepts a balanced journal persisted through the repository', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    $repository = new JournalRepository;

    $headerId = $repository->createHeader(ledgerHeader($branch->getKey(), $user->getKey()));
    $repository->createDetails(ledgerLines(
        $headerId,
        '2026-06-15',
        CoaAccount::factory()->create()->getKey(),
        CoaAccount::factory()->create()->getKey(),
    ));

    DB::statement('SET CONSTRAINTS ALL IMMEDIATE');

    $lines = $repository->detailsFor($headerId, '2026-06-15');

    expect($lines)->toHaveCount(2)
        ->and($lines[0]->debit)->toBe('100.00')
        ->and($lines[0]->credit)->toBe('0.00')
        ->and($lines[1]->debit)->toBe('0.00')
        ->and($lines[1]->credit)->toBe('100.00');
});
