<?php

declare(strict_types=1);

use App\Domain\Closing\ClosingPipelineService;
use App\Domain\Closing\Models\AccountingPeriod;
use App\Domain\Security\Models\Branch;
use App\Models\User;

it('rejects second closing on same branch period', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    AccountingPeriod::factory()->create(['branch_id' => $branch->id, 'business_date' => '2026-06-15']);

    $svc = app(ClosingPipelineService::class);
    $svc->closeDay($branch->id, '2026-06-15', $user->id);

    expect(fn () => $svc->closeDay($branch->id, '2026-06-15', $user->id))->toThrow(RuntimeException::class);
});
