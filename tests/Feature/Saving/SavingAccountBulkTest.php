<?php

declare(strict_types=1);

use App\Domain\Saving\Enums\SavingAccountStatus;
use App\Domain\Saving\Models\SavingAccount;
use App\Domain\Security\Models\Branch;
use App\Domain\Security\Models\Permission;
use App\Domain\Security\Models\Role;
use App\Domain\Security\Models\UserBranchRole;
use App\Livewire\Saving\AccountIndex;
use App\Models\User;
use Livewire\Livewire;

it('deletes only pending zero-balance accounts in a batch', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();

    $role = Role::factory()->create();
    $role->permissions()->attach(Permission::factory()->create([
        'module' => 'SAVING',
        'code' => 'saving.account.open',
    ]));
    UserBranchRole::factory()->create([
        'user_id' => $user->id,
        'branch_id' => $branch->id,
        'role_id' => $role->id,
    ]);

    $pending = SavingAccount::factory()->create([
        'branch_id' => $branch->id,
        'approval_status' => 'PENDING_APPROVAL',
        'balance' => '0.00',
    ]);
    $active = SavingAccount::factory()->create([
        'branch_id' => $branch->id,
        'approval_status' => 'APPROVED',
        'status' => SavingAccountStatus::ACTIVE,
        'balance' => '250000.00',
    ]);

    $this->actingAs($user)->withSession(['active_branch_id' => $branch->id]);

    Livewire::test(AccountIndex::class)
        ->set('selectedIds', [$pending->id, $active->id])
        ->call('bulkDelete')
        ->assertOk();

    expect(SavingAccount::query()->whereKey($pending->id)->exists())->toBeFalse()
        ->and(SavingAccount::query()->whereKey($active->id)->exists())->toBeTrue();
});
