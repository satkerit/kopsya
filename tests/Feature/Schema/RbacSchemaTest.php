<?php

declare(strict_types=1);

use App\Domain\Security\Models\Permission;
use App\Domain\Security\Models\Role;
use App\Domain\Security\Models\UserBranchRole;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('stores the approval limit as a precise monetary string', function (): void {
    $role = Role::factory()->withApprovalLimit('15000000.50')->create();

    expect($role->max_approval_limit)->toBe('15000000.50');
});

it('rejects a duplicate permission code', function (): void {
    Permission::factory()->create(['code' => 'saving.deposit.create']);

    expect(fn () => DB::table('permissions')->insert([
        'module' => 'SAVING',
        'code' => 'saving.deposit.create',
        'name' => 'Izin Duplikat',
        'is_critical' => false,
    ]))->toThrow(QueryException::class);
});

it('attaches permissions to a role through the pivot', function (): void {
    $role = Role::factory()->create();
    $permissions = Permission::factory()->count(2)->create();

    $role->permissions()->attach($permissions->modelKeys());

    expect($role->permissions()->count())->toBe(2);
});

it('cascades pivot rows when a permission is removed', function (): void {
    $role = Role::factory()->create();
    $permission = Permission::factory()->create();
    $role->permissions()->attach($permission->getKey());

    $permission->delete();

    expect(DB::table('role_permissions')->count())->toBe(0);
});

it('rejects a duplicate user branch role assignment', function (): void {
    $assignment = UserBranchRole::factory()->create();

    expect(fn () => DB::table('user_branch_roles')->insert([
        'user_id' => $assignment->user_id,
        'branch_id' => $assignment->branch_id,
        'role_id' => $assignment->role_id,
        'is_default' => false,
        'valid_from' => '2026-02-01',
    ]))->toThrow(QueryException::class);
});

it('casts the assignment validity window to dates', function (): void {
    $assignment = UserBranchRole::factory()->expired('2026-06-30')->create();

    expect($assignment->refresh()->valid_from->toDateString())->toBe('2026-01-01')
        ->and($assignment->valid_until?->toDateString())->toBe('2026-06-30');
});

it('uses an index for the user branch lookup', function (): void {
    DB::statement('SET LOCAL enable_seqscan = off');

    $plan = collect(DB::select(
        'EXPLAIN SELECT 1 FROM user_branch_roles WHERE user_id = ? AND branch_id = ?',
        [1, 1]
    ))->pluck('QUERY PLAN')->implode(' ');

    expect($plan)->toContain('idx_ubr');
});
