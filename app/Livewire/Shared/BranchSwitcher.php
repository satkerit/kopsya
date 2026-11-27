<?php

declare(strict_types=1);

namespace App\Livewire\Shared;

use App\Domain\Security\ScopeAwareRbacService;
use App\Http\Middleware\EnsureActiveBranchSelected;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;
use Illuminate\View\View;
use Livewire\Component;

/**
 * Lets a signed-in user pick which of their assigned branches is active.
 * Livewire 4 instantiates components with `new $class`, so the service is
 * resolved from the container instead of constructor injection.
 */
final class BranchSwitcher extends Component
{
    public function switchTo(mixed $branchId): void
    {
        $userId = (int) Auth::id();
        $branchId = (int) $branchId;

        abort_if($userId === 0, 403);
        abort_unless(app(ScopeAwareRbacService::class)->hasBranchAccess($userId, $branchId), 403);

        session([EnsureActiveBranchSelected::SESSION_KEY => $branchId]);
        Context::add('branch_id', $branchId);

        $this->redirect(url()->previous('/'));
    }

    public function render(): View
    {
        $userId = (int) Auth::id();

        $branches = $userId > 0
            ? app(ScopeAwareRbacService::class)->branchesFor($userId)
            : collect();

        return view('livewire.shared.branch-switcher', [
            'branches' => $branches,
            'activeBranchId' => (int) session(EnsureActiveBranchSelected::SESSION_KEY),
        ]);
    }
}
