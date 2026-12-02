<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Security\Models\Role;
use App\Domain\Security\ScopeAwareRbacService;
use App\Http\Middleware\EnsureActiveBranchSelected;
use App\Models\User;

final class RolePolicy
{
    public function __construct(private readonly ScopeAwareRbacService $rbac) {}

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'security.role.manage');
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'security.role.manage');
    }

    public function update(User $user, Role $role): bool
    {
        return $this->allows($user, 'security.role.manage');
    }

    public function delete(User $user, Role $role): bool
    {
        return ! $role->is_system_locked && $this->allows($user, 'security.role.manage');
    }

    private function allows(User $user, string $permissionCode): bool
    {
        $branchId = (int) session(EnsureActiveBranchSelected::SESSION_KEY);

        return $branchId > 0
            && $this->rbac->allows((int) $user->getKey(), $branchId, $permissionCode);
    }
}
