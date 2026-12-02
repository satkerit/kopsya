<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Financing\Models\FinancingAccount;
use App\Domain\Security\Models\UserBranchRole;
use App\Domain\Security\ScopeAwareRbacService;
use App\Http\Middleware\EnsureActiveBranchSelected;
use App\Models\User;

/**
 * Scope-aware gate for the financing module (AGENTS.md §3.C). Approval is only
 * granted inside the user's active branch, never for the maker's own submission,
 * and only up to the approval limit of the role held in that branch.
 */
final class FinancingAccountPolicy
{
    public function __construct(private readonly ScopeAwareRbacService $rbac) {}

    public function viewAny(User $user): bool
    {
        return $this->allowsAny($user, [
            'financing.application.create',
            'financing.application.approve',
            'financing.disbursement.create',
            'financing.installment.create',
        ]);
    }

    public function submit(User $user): bool
    {
        return $this->allows($user, 'financing.application.create');
    }

    public function approve(User $user, FinancingAccount $account): bool
    {
        if (! $this->inActiveBranch($account) || ! $this->allows($user, 'financing.application.approve')) {
            return false;
        }

        // Maker ≠ Checker: the submitter may never approve their own contract.
        if ((int) $account->created_by === (int) $user->getKey()) {
            return false;
        }

        $limit = $this->approvalLimit($user);

        return $limit === null || bccomp((string) $account->principal_amount, $limit, 2) <= 0;
    }

    public function disburse(User $user, FinancingAccount $account): bool
    {
        return $this->inActiveBranch($account)
            && $this->allows($user, 'financing.disbursement.create');
    }

    public function pay(User $user, FinancingAccount $account): bool
    {
        return $this->inActiveBranch($account)
            && $this->allows($user, 'financing.installment.create');
    }

    /**
     * Highest max_approval_limit among the roles the user holds in the active
     * branch; null means no limit is configured for any of them.
     */
    private function approvalLimit(User $user): ?string
    {
        $limit = UserBranchRole::query()
            ->join('roles', 'roles.id', '=', 'user_branch_roles.role_id')
            ->where('user_branch_roles.user_id', $user->getKey())
            ->where('user_branch_roles.branch_id', $this->activeBranchId())
            ->max('roles.max_approval_limit');

        return $limit === null ? null : (string) $limit;
    }

    private function inActiveBranch(FinancingAccount $account): bool
    {
        return (int) $account->branch_id === $this->activeBranchId();
    }

    /**
     * @param  list<string>  $permissionCodes
     */
    private function allowsAny(User $user, array $permissionCodes): bool
    {
        foreach ($permissionCodes as $code) {
            if ($this->allows($user, $code)) {
                return true;
            }
        }

        return false;
    }

    private function allows(User $user, string $permissionCode): bool
    {
        $branchId = $this->activeBranchId();

        return $branchId > 0
            && $this->rbac->allows((int) $user->getKey(), $branchId, $permissionCode);
    }

    private function activeBranchId(): int
    {
        return (int) session(EnsureActiveBranchSelected::SESSION_KEY);
    }
}
