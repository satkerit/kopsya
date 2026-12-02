<?php

declare(strict_types=1);

namespace App\Livewire\Saving;

use App\Domain\Saving\Models\SavingAccount;
use App\Domain\Security\ScopeAwareRbacService;
use App\Http\Middleware\EnsureActiveBranchSelected;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Bilyet Deposito')]
final class BilyetView extends Component
{
    public SavingAccount $account;

    public function mount(SavingAccount $account): void
    {
        $branchId = (int) session(EnsureActiveBranchSelected::SESSION_KEY);
        $allowed = $branchId > 0 && app(ScopeAwareRbacService::class)->allows((int) auth()->id(), $branchId, 'saving.account.open');
        abort_unless($allowed && $account->bilyet_number !== null, 403);

        $this->account = $account->load(['member', 'product', 'branch']);
    }

    public function render(): View
    {
        return view('livewire.saving.bilyet-view');
    }
}
