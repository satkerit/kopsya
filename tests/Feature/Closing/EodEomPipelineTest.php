<?php

declare(strict_types=1);

use App\Domain\Accounting\Dto\JournalEntry;
use App\Domain\Accounting\Dto\JournalLine;
use App\Domain\Accounting\Exceptions\ClosedPeriodException;
use App\Domain\Accounting\JournalEngineService;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Closing\ClosingPipelineService;
use App\Domain\Closing\Enums\AccountingPeriodStatus;
use App\Domain\Closing\Models\AccountingPeriod;
use App\Domain\Security\Models\Branch;
use App\Models\User;

it('closes per branch, rejects double close, and rejects posting on closed period', function (): void {
    $a = Branch::factory()->create();
    $b = Branch::factory()->create();
    $user = User::factory()->create();
    AccountingPeriod::factory()->create(['branch_id' => $a->id, 'business_date' => '2026-06-15']);
    AccountingPeriod::factory()->create(['branch_id' => $b->id, 'business_date' => '2026-06-15']);

    $svc = app(ClosingPipelineService::class);
    $svc->closeDay($a->id, '2026-06-15', $user->id);

    expect(AccountingPeriod::query()->where('branch_id', $a->id)->whereDate('business_date', '2026-06-15')->value('status'))->toBe(AccountingPeriodStatus::CLOSED)
        ->and(AccountingPeriod::query()->where('branch_id', $b->id)->whereDate('business_date', '2026-06-15')->value('status'))->toBe(AccountingPeriodStatus::OPEN);

    expect(fn () => $svc->closeDay($a->id, '2026-06-15', $user->id))->toThrow(RuntimeException::class);

    $debit = CoaAccount::factory()->create();
    $credit = CoaAccount::factory()->create();
    expect(fn () => app(JournalEngineService::class)->post(new JournalEntry('JV/X/1', $a->id, '2026-06-15', 'MANUAL', 1, 'tes', $user->id, [
        new JournalLine($debit->id, '10.00', '0.00'),
        new JournalLine($credit->id, '0.00', '10.00'),
    ])))->toThrow(ClosedPeriodException::class);
});
