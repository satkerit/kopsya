<?php

declare(strict_types=1);

use App\Domain\Security\Models\Branch;
use App\Domain\Security\Models\Permission;
use App\Domain\Security\Models\Role;
use App\Domain\Security\Models\UserBranchRole;
use App\Livewire\Admin\RoleForm;
use App\Livewire\Admin\RoleIndex;
use App\Livewire\Admin\UserForm;
use App\Livewire\Admin\UserIndex;
use App\Models\User;
use Livewire\Livewire;

function grantSecurityPermissions(User $user, Branch $branch, array $codes): void
{
    $role = Role::factory()->create();
    $permissions = collect($codes)->map(fn (string $code) => Permission::query()->firstOrCreate(
        ['code' => $code],
        ['module' => 'SECURITY', 'name' => $code, 'is_critical' => false],
    ));
    $role->permissions()->syncWithoutDetaching($permissions->pluck('id'));

    UserBranchRole::factory()->create([
        'user_id' => $user->id,
        'branch_id' => $branch->id,
        'role_id' => $role->id,
    ]);
}

it('renders role management for authorized user', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    grantSecurityPermissions($user, $branch, ['security.role.manage']);

    $this->actingAs($user)->withSession(['active_branch_id' => $branch->id]);

    Livewire::test(RoleIndex::class)
        ->assertOk();
});

it('creates a role with permissions', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    grantSecurityPermissions($user, $branch, ['security.role.manage']);
    $permission = Permission::factory()->create(['module' => 'MEMBER', 'code' => 'member.cif.view', 'name' => 'Lihat Anggota']);

    $this->actingAs($user)->withSession(['active_branch_id' => $branch->id]);

    Livewire::test(RoleForm::class)
        ->call('openForm')
        ->set('code', 'TEST_ROLE')
        ->set('name', 'Role Test')
        ->set('maxApprovalLimit', '1000000.00')
        ->set('selectedPermissions', [$permission->id])
        ->call('save')
        ->assertHasNoErrors();

    $role = Role::query()->where('code', 'TEST_ROLE')->first();
    expect($role)->not->toBeNull()
        ->and($role->permissions()->pluck('permissions.id')->all())->toContain($permission->id);
});

it('renders user management and creates user with branch role assignment', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    grantSecurityPermissions($user, $branch, ['security.user.manage']);
    $role = Role::factory()->create(['code' => 'TELLER_TEST', 'name' => 'Teller Test']);

    $this->actingAs($user)->withSession(['active_branch_id' => $branch->id]);

    Livewire::test(UserIndex::class)->assertOk();

    Livewire::test(UserForm::class)
        ->call('openForm')
        ->set('name', 'User Baru')
        ->set('email', 'baru@example.com')
        ->set('password', 'password123')
        ->set('assignments', [[
            'branch_id' => (string) $branch->id,
            'role_id' => (string) $role->id,
            'valid_from' => now()->toDateString(),
            'valid_until' => '',
            'is_default' => true,
        ]])
        ->call('save')
        ->assertHasNoErrors();

    $created = User::query()->where('email', 'baru@example.com')->first();
    expect($created)->not->toBeNull()
        ->and($created->branchRoles()->count())->toBe(1)
        ->and($created->branchRoles()->first()->role_id)->toBe($role->id);
});

it('shows only menus allowed by user permissions', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    $role = Role::factory()->create();

    $permission = Permission::query()->firstOrCreate(
        ['code' => 'member.cif.view'],
        ['module' => 'MEMBER', 'name' => 'Lihat Anggota', 'is_critical' => false],
    );
    $role->permissions()->syncWithoutDetaching([$permission->id]);
    UserBranchRole::factory()->create(['user_id' => $user->id, 'branch_id' => $branch->id, 'role_id' => $role->id]);

    $this->actingAs($user)
        ->withSession(['active_branch_id' => $branch->id])
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Anggota (CIF)')
        ->assertDontSee('Manajemen User')
        ->assertDontSee('Manajemen Role');
});
