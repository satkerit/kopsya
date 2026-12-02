<?php

declare(strict_types=1);

use App\Domain\Parameter\Enums\ParameterDataType;
use App\Domain\Parameter\Enums\ParameterRequestStatus;
use App\Domain\Parameter\Models\ParameterChangeRequest;
use App\Domain\Parameter\Models\ParameterGroup;
use App\Domain\Parameter\Models\SystemParameter;
use App\Domain\Security\Models\Branch;
use App\Domain\Security\Models\Permission;
use App\Domain\Security\Models\Role;
use App\Domain\Security\Models\UserBranchRole;
use App\Livewire\Parameters\ParameterForm;
use App\Livewire\Parameters\ParameterIndex;
use App\Models\User;
use Livewire\Livewire;

function grantParameterPermissions(User $user, Branch $branch, array $codes): void
{
    $role = Role::factory()->create();
    $permissions = collect($codes)->map(fn (string $code) => Permission::query()->firstOrCreate(
        ['code' => $code],
        ['module' => 'PARAMETER', 'name' => $code, 'is_critical' => false],
    ));
    $role->permissions()->syncWithoutDetaching($permissions->pluck('id'));

    UserBranchRole::factory()->create([
        'user_id' => $user->id,
        'branch_id' => $branch->id,
        'role_id' => $role->id,
    ]);
}

function makeParameter(string $key = 'saving.min_balance_wadiah', string $value = '25000.00'): SystemParameter
{
    $group = ParameterGroup::query()->firstOrCreate(
        ['code' => 'GENERAL'],
        ['name' => 'General', 'sort_order' => 1],
    );

    return SystemParameter::factory()->create([
        'group_id' => $group->id,
        'param_key' => $key,
        'label' => 'Minimum Balance',
        'data_type' => ParameterDataType::DECIMAL,
        'default_value' => $value,
        'current_value' => $value,
    ]);
}

it('renders parameter list for authorized user', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    grantParameterPermissions($user, $branch, ['parameter.view']);

    $parameter = makeParameter();

    $this->actingAs($user)->withSession(['active_branch_id' => $branch->id]);

    Livewire::test(ParameterIndex::class)
        ->assertOk()
        ->assertSee($parameter->param_key)
        ->assertSee('Minimum Balance');
});

it('allows maker to submit parameter change request through UI', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    grantParameterPermissions($user, $branch, ['parameter.view', 'parameter.request']);

    $parameter = makeParameter();

    $this->actingAs($user)->withSession(['active_branch_id' => $branch->id]);

    Livewire::test(ParameterForm::class)
        ->call('open', $parameter->id)
        ->set('value', '50000.00')
        ->set('reason', 'Penyesuaian kebijakan minimum saldo')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('parameter-requested');

    $request = ParameterChangeRequest::query()->first();

    expect($request)->not->toBeNull()
        ->and($request->status)->toBe(ParameterRequestStatus::PENDING)
        ->and($request->requested_value)->toBe('50000.00')
        ->and($request->requested_by)->toBe($user->id)
        ->and($parameter->refresh()->current_value)->toBe('25000.00');
});

it('allows approver to approve pending parameter request', function (): void {
    $branch = Branch::factory()->create();
    $maker = User::factory()->create();
    $approver = User::factory()->create();
    grantParameterPermissions($maker, $branch, ['parameter.view', 'parameter.request']);
    grantParameterPermissions($approver, $branch, ['parameter.view', 'parameter.approve']);

    $parameter = makeParameter();
    $request = ParameterChangeRequest::query()->forceCreate([
        'parameter_id' => $parameter->id,
        'branch_id' => null,
        'requested_by' => $maker->id,
        'requested_value' => '50000.00',
        'reason' => 'Perubahan nilai',
        'status' => ParameterRequestStatus::PENDING,
        'requested_at' => now(),
    ]);

    $this->actingAs($approver)->withSession(['active_branch_id' => $branch->id]);

    Livewire::test(ParameterIndex::class)
        ->call('confirmApprove', $request->id)
        ->call('approve')
        ->assertHasNoErrors();

    expect($request->refresh()->status)->toBe(ParameterRequestStatus::APPROVED)
        ->and($parameter->refresh()->current_value)->toBe('50000.00');
});

it('allows approver to reject pending parameter request with reason', function (): void {
    $branch = Branch::factory()->create();
    $maker = User::factory()->create();
    $approver = User::factory()->create();
    grantParameterPermissions($maker, $branch, ['parameter.view', 'parameter.request']);
    grantParameterPermissions($approver, $branch, ['parameter.view', 'parameter.approve']);

    $parameter = makeParameter();
    $request = ParameterChangeRequest::query()->forceCreate([
        'parameter_id' => $parameter->id,
        'branch_id' => null,
        'requested_by' => $maker->id,
        'requested_value' => '50000.00',
        'reason' => 'Perubahan nilai',
        'status' => ParameterRequestStatus::PENDING,
        'requested_at' => now(),
    ]);

    $this->actingAs($approver)->withSession(['active_branch_id' => $branch->id]);

    Livewire::test(ParameterIndex::class)
        ->call('startReject', $request->id)
        ->set('rejectionReason', 'Nilai belum sesuai kebijakan.')
        ->call('reject')
        ->assertHasNoErrors();

    expect($request->refresh()->status)->toBe(ParameterRequestStatus::REJECTED)
        ->and($parameter->refresh()->current_value)->toBe('25000.00');
});

it('prevents maker from approving own parameter request through UI', function (): void {
    $branch = Branch::factory()->create();
    $maker = User::factory()->create();
    grantParameterPermissions($maker, $branch, ['parameter.view', 'parameter.request', 'parameter.approve']);

    $parameter = makeParameter();
    $request = ParameterChangeRequest::query()->forceCreate([
        'parameter_id' => $parameter->id,
        'branch_id' => null,
        'requested_by' => $maker->id,
        'requested_value' => '50000.00',
        'reason' => 'Perubahan nilai',
        'status' => ParameterRequestStatus::PENDING,
        'requested_at' => now(),
    ]);

    $this->actingAs($maker)->withSession(['active_branch_id' => $branch->id]);

    Livewire::test(ParameterIndex::class)
        ->call('confirmApprove', $request->id)
        ->call('approve')
        ->assertHasErrors(['approval']);

    expect($request->refresh()->status)->toBe(ParameterRequestStatus::PENDING)
        ->and($parameter->refresh()->current_value)->toBe('25000.00');
});
