<?php

declare(strict_types=1);

use App\Domain\Accounting\Dto\JournalEntry;
use App\Domain\Accounting\Dto\JournalLine;
use App\Domain\Accounting\Exceptions\ClosedPeriodException;
use App\Domain\Accounting\Exceptions\UnbalancedJournalException;
use App\Domain\Accounting\JournalEngineService;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Accounting\Repositories\JournalRepository;
use App\Domain\Closing\Models\AccountingPeriod;
use App\Domain\Security\Models\Branch;
use App\Models\User;
use Illuminate\Support\Facades\DB;

function journalEntry(Branch $branch, User $user, CoaAccount $debit, CoaAccount $credit, string $debitAmount = '100.00', string $creditAmount = '100.00'): JournalEntry
{
    return new JournalEntry(
        journalNumber: 'JV/'.fake()->unique()->numerify('2026/######'),
        branchId: $branch->getKey(),
        transactionDate: '2026-06-15',
        referenceType: 'SAVING_DEPOSIT',
        referenceId: 1,
        description: 'Setoran',
        createdBy: $user->getKey(),
        lines: [
            new JournalLine($debit->getKey(), $debitAmount, '0.00'),
            new JournalLine($credit->getKey(), '0.00', $creditAmount),
        ],
    );
}

it('rejects an unbalanced journal before touching the database', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    AccountingPeriod::factory()->create(['branch_id' => $branch->getKey(), 'business_date' => '2026-06-15']);
    $debit = CoaAccount::factory()->create();
    $credit = CoaAccount::factory()->create();
    $engine = app(JournalEngineService::class);

    expect(fn () => $engine->post(journalEntry($branch, $user, $debit, $credit, '100.00', '80.00')))
        ->toThrow(UnbalancedJournalException::class);

    expect(DB::table('journal_headers')->count())->toBe(0)
        ->and(DB::table('journal_details')->count())->toBe(0);
});

it('rejects posting to a closed period', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    AccountingPeriod::factory()->closed()->create(['branch_id' => $branch->getKey(), 'business_date' => '2026-06-15']);
    $debit = CoaAccount::factory()->create();
    $credit = CoaAccount::factory()->create();
    $engine = app(JournalEngineService::class);

    expect(fn () => $engine->post(journalEntry($branch, $user, $debit, $credit)))
        ->toThrow(ClosedPeriodException::class);
});

it('reverses a journal with opposite lines and no change to original rows', function (): void {
    $branch = Branch::factory()->create();
    $maker = User::factory()->create();
    $approver = User::factory()->create();
    AccountingPeriod::factory()->create(['branch_id' => $branch->getKey(), 'business_date' => '2026-06-15']);
    $debit = CoaAccount::factory()->create();
    $credit = CoaAccount::factory()->create();
    $engine = app(JournalEngineService::class);
    $repository = app(JournalRepository::class);

    $journalId = $engine->post(journalEntry($branch, $maker, $debit, $credit));
    $original = $repository->detailsFor($journalId, '2026-06-15')->map(fn ($l) => [(string) $l->debit, (string) $l->credit])->all();

    $reversalId = $engine->reverseJournal($journalId, 'Salah input', $maker->getKey(), $approver->getKey());

    expect($repository->detailsFor($journalId, '2026-06-15')->map(fn ($l) => [(string) $l->debit, (string) $l->credit])->all())
        ->toBe($original);

    $reversal = $repository->detailsFor($reversalId, '2026-06-15');
    expect($reversal)->toHaveCount(2)
        ->and((string) $reversal[0]->debit)->toBe('0.00')
        ->and((string) $reversal[0]->credit)->toBe('100.00')
        ->and((string) $reversal[1]->debit)->toBe('100.00')
        ->and((string) $reversal[1]->credit)->toBe('0.00');

    $header = $repository->findHeader($journalId, '2026-06-15');
    expect((bool) $header->is_reversed)->toBeTrue()
        ->and((int) $header->reversed_by_journal_id)->toBe($reversalId);
});

it('rejects self-approval and double reversal', function (): void {
    $branch = Branch::factory()->create();
    $maker = User::factory()->create();
    $approver = User::factory()->create();
    AccountingPeriod::factory()->create(['branch_id' => $branch->getKey(), 'business_date' => '2026-06-15']);
    $debit = CoaAccount::factory()->create();
    $credit = CoaAccount::factory()->create();
    $engine = app(JournalEngineService::class);

    $journalId = $engine->post(journalEntry($branch, $maker, $debit, $credit));

    expect(fn () => $engine->reverseJournal($journalId, 'x', $maker->getKey(), $maker->getKey()))
        ->toThrow(RuntimeException::class);

    $engine->reverseJournal($journalId, 'x', $maker->getKey(), $approver->getKey());

    expect(fn () => $engine->reverseJournal($journalId, 'x', $maker->getKey(), $approver->getKey()))
        ->toThrow(RuntimeException::class);
});
