<?php

declare(strict_types=1);

namespace App\Livewire\Teller\Concerns;

use App\Domain\Security\ScopeAwareRbacService;
use App\Http\Middleware\EnsureActiveBranchSelected;

/**
 * Shared authorization for the Teller module. The TELLER catalogue module owns
 * its own teller.* permissions instead of borrowing saving.*, so the whole
 * workstation gates against one source of truth (AGENTS.md §3.C.1).
 */
trait AuthorizesTellerAccess
{
    /** @var list<string> */
    public const TELLER_PERMISSIONS = [
        'teller.transaction.create',
        'teller.interbranch.withdrawal',
        'teller.passbook.view',
        'teller.slip.view',
    ];

    /**
     * @param  list<string>  $permissions
     */
    protected function authorizeTeller(array $permissions): void
    {
        abort_unless(array_intersect($permissions, $this->tellerPermissions()) !== [], 403);
    }

    protected function hasTellerPermission(string $permission): bool
    {
        return in_array($permission, $this->tellerPermissions(), true);
    }

    /**
     * Every permission granted for the active (user, branch) pair. Callers
     * intersect it with the codes they need.
     *
     * @return list<string>
     */
    protected function tellerPermissions(): array
    {
        $branchId = (int) session(EnsureActiveBranchSelected::SESSION_KEY);
        $userId = (int) auth()->id();

        if ($branchId <= 0 || $userId <= 0) {
            return [];
        }

        return app(ScopeAwareRbacService::class)->permissionsFor($userId, $branchId);
    }
}
