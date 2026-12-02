<?php

declare(strict_types=1);

use App\Domain\Accounting\Repositories\JournalRepository;
use App\Domain\Closing\Models\AccountingPeriod;
use App\Domain\Security\Models\Branch;
use App\Domain\Security\Models\Permission;
use App\Domain\Security\Models\Role;
use App\Domain\Security\Models\UserBranchRole;
use App\Livewire\Accounting\JournalIndex;
use App\Models\User;
use Livewire\Livewire;

function grantAccounting(User $user, Branch $branch, string $code): void
{
    $role = Role::factory()->create();
    $role->permissions()->attach(Permission::factory()->create(['module' => 'ACCOUNTING', 'code' => $code]));
    UserBranchRole::factory()->create(['user_id' => $user->id, 'branch_id' => $branch->id, 'role_id' => $role->id]);
}

it('renders journal index without lazy loading violations', function (): void {
    $user = User::factory()->create();
    $branch = Branch::factory()->create();
    grantAccounting($user, $branch, 'accounting.report.view');
    AccountingPeriod::factory()->create(['branch_id' => $branch->id, 'business_date' => '2026-06-15']);

    app(JournalRepository::class)->createHeader([
        'journal_number' => 'JV/2026/000001',
        'branch_id' => $branch->id,
        'transaction_date' => '2026-06-15',
        'reference_type' => 'MANUAL',
        'reference_id' => 1,
        'description' => 'Tes jurnal',
        'total_debit' => '100.00',
        'total_credit' => '100.00',
        'created_by' => $user->id,
        'approved_by' => null,
    ]);

    $this->actingAs($user)->withSession(['active_branch_id' => $branch->id]);

    Livewire::test(JournalIndex::class)
        ->assertOk()
        ->assertSee('JV/2026/000001');
});
