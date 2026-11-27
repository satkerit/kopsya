<?php

declare(strict_types=1);

use App\Domain\Parameter\Enums\ParameterDataType;
use App\Domain\Parameter\Models\SystemParameter;
use App\Domain\Security\Models\Branch;
use App\Domain\Security\Models\Permission;
use App\Domain\Security\Models\Role;
use App\Domain\Security\Models\UserBranchRole;
use App\Models\User;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    Route::middleware(['web', 'branch.selected', 'branch.permission:parameter.view'])
        ->get('/_test/branch-scope', fn (): string => 'ok');

    Route::middleware(['web', 'session.idle'])
        ->get('/_test/idle', fn (): string => 'ok');
});

it('rejects a request when no branch has been selected', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/_test/branch-scope')->assertForbidden();
});

it('rejects a user with no assignment in the active branch', function (): void {
    $user = User::factory()->create();
    $branch = Branch::factory()->create();

    $this->actingAs($user)
        ->withSession(['active_branch_id' => $branch->id])
        ->get('/_test/branch-scope')
        ->assertForbidden();
});

it('allows a user whose role grants the permission in the active branch', function (): void {
    $user = User::factory()->create();
    $branch = Branch::factory()->create();
    $role = Role::factory()->create();
    $role->permissions()->attach(Permission::factory()->create([
        'module' => 'PARAMETER',
        'code' => 'parameter.view',
    ]));

    UserBranchRole::factory()->create([
        'user_id' => $user->id,
        'branch_id' => $branch->id,
        'role_id' => $role->id,
    ]);

    $this->actingAs($user)
        ->withSession(['active_branch_id' => $branch->id])
        ->get('/_test/branch-scope')
        ->assertOk();
});

it('rejects an assignment whose validity window has expired', function (): void {
    $user = User::factory()->create();
    $branch = Branch::factory()->create();
    $role = Role::factory()->create();
    $role->permissions()->attach(Permission::factory()->create([
        'module' => 'PARAMETER',
        'code' => 'parameter.view',
    ]));

    UserBranchRole::factory()->create([
        'user_id' => $user->id,
        'branch_id' => $branch->id,
        'role_id' => $role->id,
        'valid_from' => now()->subYear()->toDateString(),
        'valid_until' => now()->subDay()->toDateString(),
    ]);

    $this->actingAs($user)
        ->withSession(['active_branch_id' => $branch->id])
        ->get('/_test/branch-scope')
        ->assertForbidden();
});

it('rejects an assignment that starts in the future', function (): void {
    $user = User::factory()->create();
    $branch = Branch::factory()->create();
    $role = Role::factory()->create();
    $role->permissions()->attach(Permission::factory()->create([
        'module' => 'PARAMETER',
        'code' => 'parameter.view',
    ]));

    UserBranchRole::factory()->create([
        'user_id' => $user->id,
        'branch_id' => $branch->id,
        'role_id' => $role->id,
        'valid_from' => now()->addMonth()->toDateString(),
    ]);

    $this->actingAs($user)
        ->withSession(['active_branch_id' => $branch->id])
        ->get('/_test/branch-scope')
        ->assertForbidden();
});

it('drops the cached permission set when the assignment is revoked', function (): void {
    $user = User::factory()->create();
    $branch = Branch::factory()->create();
    $role = Role::factory()->create();
    $role->permissions()->attach(Permission::factory()->create([
        'module' => 'PARAMETER',
        'code' => 'parameter.view',
    ]));

    $assignment = UserBranchRole::factory()->create([
        'user_id' => $user->id,
        'branch_id' => $branch->id,
        'role_id' => $role->id,
    ]);

    $this->actingAs($user)->withSession(['active_branch_id' => $branch->id]);

    $this->get('/_test/branch-scope')->assertOk();

    $assignment->delete();

    $this->get('/_test/branch-scope')->assertForbidden();
});

it('ends an idle session once the configured timeout elapses', function (): void {
    SystemParameter::factory()->create([
        'param_key' => 'security.session_timeout_minutes',
        'data_type' => ParameterDataType::INTEGER,
        'default_value' => '15',
        'current_value' => '15',
    ]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->withSession(['last_activity_at' => now()->subMinutes(30)->getTimestamp()])
        ->get('/_test/idle')
        ->assertStatus(419);
});
