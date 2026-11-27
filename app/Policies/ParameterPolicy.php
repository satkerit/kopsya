<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Security\ScopeAwareRbacService;
use App\Http\Middleware\EnsureActiveBranchSelected;
use App\Models\User;

/**
 * Scope-aware gate for the parameter module (AGENTS.md §3.C.1): a permission is
 * only granted inside the branch the user currently has selected.
 */
final class ParameterPolicy
{
    public function __construct(private readonly ScopeAwareRbacService $rbac) {}

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'parameter.view');
    }

    public function request(User $user): bool
    {
        return $this->allows($user, 'parameter.request');
    }

    public function approve(User $user): bool
    {
        return $this->allows($user, 'parameter.approve');
    }

    private function allows(User $user, string $permissionCode): bool
    {
        $branchId = (int) session(EnsureActiveBranchSelected::SESSION_KEY);

        return $branchId > 0
            && $this->rbac->allows((int) $user->getKey(), $branchId, $permissionCode);
    }
}
