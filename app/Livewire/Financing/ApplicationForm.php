<?php

declare(strict_types=1);

namespace App\Livewire\Financing;

use App\Domain\Financing\Actions\SubmitFinancingAction;
use App\Domain\Financing\Models\FinancingAccount;
use App\Domain\Financing\Models\FinancingProduct;
use App\Domain\Member\Models\Member;
use App\Http\Middleware\EnsureActiveBranchSelected;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Pengajuan Pembiayaan')]
final class ApplicationForm extends Component
{
    public string $member_id = '';

    public string $financing_product_id = '';

    public string $account_number = '';

    public string $akad_type = 'MURABAHAH';

    public string $principal_amount = '0.00';

    public string $margin_amount = '0.00';

    public string $tenor_months = '12';

    /** Langkah wizard aktif (1–3). */
    public int $step = 1;

    public function mount(): void
    {
        $this->authorize('submit', FinancingAccount::class);
    }

    /** @return Collection<int, Member> */
    #[Computed]
    public function members()
    {
        return Member::query()
            ->where('branch_id', (int) session(EnsureActiveBranchSelected::SESSION_KEY))
            ->orderBy('name')
            ->get(['id', 'cif', 'name']);
    }

    /** @return Collection<int, FinancingProduct> */
    #[Computed]
    public function products()
    {
        return FinancingProduct::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'akad_type']);
    }

    /** @return array<string, array<int, string>> */
    private function rulesForStep(int $step): array
    {
        return match ($step) {
            1 => [
                'member_id' => ['required', 'integer'],
                'financing_product_id' => ['required', 'integer'],
                'account_number' => ['required', 'string', 'max:30'],
            ],
            2 => [
                'akad_type' => ['required', 'string'],
                'principal_amount' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
                'margin_amount' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
                'tenor_months' => ['required', 'integer', 'min:1'],
            ],
            default => [
                'member_id' => ['required', 'integer'],
                'financing_product_id' => ['required', 'integer'],
                'account_number' => ['required', 'string', 'max:30'],
                'akad_type' => ['required', 'string'],
                'principal_amount' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
                'margin_amount' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
                'tenor_months' => ['required', 'integer', 'min:1'],
            ],
        };
    }

    public function nextStep(): void
    {
        $this->validate($this->rulesForStep($this->step));
        $this->step = min(3, $this->step + 1);
    }

    public function previousStep(): void
    {
        $this->resetValidation();
        $this->step = max(1, $this->step - 1);
    }

    public function goToStep(int $step): void
    {
        if ($step < $this->step && $step >= 1) {
            $this->resetValidation();
            $this->step = $step;
        }
    }

    /** Samakan akad dengan produk yang dipilih pada langkah 1. */
    public function updatedFinancingProductId(): void
    {
        $product = FinancingProduct::query()->find($this->financing_product_id);

        if ($product) {
            $this->akad_type = $product->akad_type->value;
        }
    }

    #[Computed]
    public function selectedMember(): ?Member
    {
        return $this->member_id === '' ? null : $this->members->firstWhere('id', (int) $this->member_id);
    }

    #[Computed]
    public function selectedProduct(): ?FinancingProduct
    {
        return $this->financing_product_id === '' ? null : $this->products->firstWhere('id', (int) $this->financing_product_id);
    }

    #[Computed]
    public function totalPrice(): string
    {
        $pattern = '/^\d+(\.\d{1,2})?$/';

        if (! preg_match($pattern, $this->principal_amount) || ! preg_match($pattern, $this->margin_amount)) {
            return '0.00';
        }

        return Money::add($this->principal_amount, $this->margin_amount);
    }

    #[Computed]
    public function monthlyInstallment(): string
    {
        $tenor = (int) $this->tenor_months;

        if ($tenor < 1) {
            return '0.00';
        }

        return Money::div($this->totalPrice, (string) $tenor);
    }

    public function submit(SubmitFinancingAction $action): mixed
    {
        $this->authorize('submit', FinancingAccount::class);

        $data = $this->validate($this->rulesForStep(3));
        $data['branch_id'] = (int) session('active_branch_id');
        $data['created_by'] = (int) auth()->id();
        $action->handle($data);
        session()->flash('financing-status', 'Pengajuan pembiayaan dibuat.');

        return $this->redirectRoute('financing.approvals', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.financing.application-form');
    }
}
