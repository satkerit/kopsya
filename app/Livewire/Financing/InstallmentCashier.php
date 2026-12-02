<?php

declare(strict_types=1);

namespace App\Livewire\Financing;

use App\Domain\Financing\Enums\FinancingStatus;
use App\Domain\Financing\FinancingInstallmentService;
use App\Domain\Financing\Models\FinancingAccount;
use App\Domain\Financing\Models\FinancingSchedule;
use App\Http\Middleware\EnsureActiveBranchSelected;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Kasir Angsuran')]
final class InstallmentCashier extends Component
{
    use WithPagination;

    public string $accountId = '';

    public string $installmentNo = '';

    public string $amount = '';

    public function mount(): void
    {
        $this->authorize('viewAny', FinancingAccount::class);
    }

    /** @return Collection<int, FinancingAccount> */
    #[Computed]
    public function accounts(): Collection
    {
        return FinancingAccount::query()
            ->where('branch_id', (int) session(EnsureActiveBranchSelected::SESSION_KEY))
            ->where('status', FinancingStatus::ACTIVE->value)
            ->orderBy('account_number')
            ->get(['id', 'account_number']);
    }

    /** @return LengthAwarePaginator<int, FinancingSchedule> */
    #[Computed]
    public function schedules(): LengthAwarePaginator
    {
        return FinancingSchedule::query()
            ->when($this->accountId !== '', fn ($q) => $q->where('financing_account_id', (int) $this->accountId))
            ->orderBy('installment_no', 'asc')
            ->paginate(12);
    }

    public function pay(FinancingInstallmentService $svc): void
    {
        $data = $this->validate([
            'accountId' => ['required', 'integer'],
            'installmentNo' => ['required', 'integer', 'min:1'],
            'amount' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
        ]);
        $account = FinancingAccount::query()->findOrFail((int) $data['accountId']);

        $this->authorize('pay', $account);

        $svc->payInstallment($account, (int) $data['installmentNo'], $data['amount'], now()->toDateString(), 'cashier:'.$account->id.':'.$data['installmentNo'].':'.microtime(true), (int) auth()->id());
        session()->flash('financing-status', 'Angsuran dibayar.');
        $this->reset('amount');
    }

    public function render(): View
    {
        return view('livewire.financing.installment-cashier');
    }
}
