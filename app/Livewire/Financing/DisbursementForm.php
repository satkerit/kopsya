<?php

declare(strict_types=1);

namespace App\Livewire\Financing;

use App\Domain\Financing\Enums\FinancingStatus;
use App\Domain\Financing\Models\FinancingAccount;
use App\Domain\Financing\ShariaRuleEngine;
use App\Http\Middleware\EnsureActiveBranchSelected;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Pencairan Pembiayaan')]
final class DisbursementForm extends Component
{
    public function mount(): void
    {
        $this->authorize('viewAny', FinancingAccount::class);
    }

    /** @return Collection<int, FinancingAccount> */
    #[Computed]
    public function accounts(): Collection
    {
        return FinancingAccount::query()
            ->with(['member:id,name,cif'])
            ->where('branch_id', (int) session(EnsureActiveBranchSelected::SESSION_KEY))
            ->where('status', FinancingStatus::APPROVED->value)
            ->orderBy('id')
            ->get();
    }

    public function disburse(int $accountId, ShariaRuleEngine $engine): void
    {
        $account = FinancingAccount::query()->findOrFail($accountId);

        $this->authorize('disburse', $account);

        $engine->activate($account, [
            'transaction_date' => now()->toDateString(),
            'actor_id' => (int) auth()->id(),
            'cash_coa_code' => '1-10-01-00',
        ]);
        $account->update(['status' => FinancingStatus::ACTIVE->value, 'disbursed_at' => now()]);
        unset($this->accounts);
    }

    public function render(): View
    {
        return view('livewire.financing.disbursement-form');
    }
}
