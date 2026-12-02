<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Security\ScopeAwareRbacService;
use App\Http\Middleware\EnsureActiveBranchSelected;
use App\Models\User;

final class UserPolicy
{
    public function __construct(private readonly ScopeAwareRbacService $rbac) {}

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'security.user.manage');
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'security.user.manage');
    }

    public function update(User $user, User $target): bool
    {
        return $this->allows($user, 'security.user.manage');
    }

    public function delete(User $user, User $target): bool
    {
        return $user->id !== $target->id && $this->allows($user, 'security.user.manage');
    }

    private function allows(User $user, string $permissionCode): bool
    {
        $branchId = (int) session(EnsureActiveBranchSelected::SESSION_KEY);

        return $branchId > 0
            && $this->rbac->allows((int) $user->getKey(), $branchId, $permissionCode);
    }
}
