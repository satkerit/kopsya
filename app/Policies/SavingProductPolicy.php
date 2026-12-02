<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Saving\Models\SavingProduct;
use App\Domain\Security\ScopeAwareRbacService;
use App\Http\Middleware\EnsureActiveBranchSelected;
use App\Models\User;

final class SavingProductPolicy
{
    public function __construct(private readonly ScopeAwareRbacService $rbac) {}

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'saving.product.view');
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'saving.product.manage');
    }

    public function update(User $user, SavingProduct $product): bool
    {
        return $this->allows($user, 'saving.product.manage');
    }

    public function delete(User $user, SavingProduct $product): bool
    {
        return $this->allows($user, 'saving.product.manage');
    }

    private function allows(User $user, string $permissionCode): bool
    {
        $branchId = (int) session(EnsureActiveBranchSelected::SESSION_KEY);

        return $branchId > 0
            && $this->rbac->allows((int) $user->getKey(), $branchId, $permissionCode);
    }
}
