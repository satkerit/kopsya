<?php

declare(strict_types=1);

namespace App\Livewire\Saving;

use App\Domain\Member\Enums\MemberApprovalStatus;
use App\Domain\Member\Models\Member;
use App\Domain\Saving\Models\SavingProduct;
use App\Domain\Saving\SavingAccountOpeningService;
use App\Domain\Security\ScopeAwareRbacService;
use App\Http\Middleware\EnsureActiveBranchSelected;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

final class AccountForm extends Component
{
    public bool $isOpen = false;

    public string $memberId = '';

    public string $savingProductId = '';

    public string $initialDeposit = '0.00';

    public bool $isDeposito = false;

    public string $termMonths = '12';

    public string $aroMode = 'NON_ARO';

    #[On('open-saving-account-form')]
    public function openForm(): void
    {
        $this->resetValidation();
        $this->reset(['memberId', 'savingProductId', 'initialDeposit', 'isDeposito', 'termMonths', 'aroMode']);
        $this->initialDeposit = '0.00';
        $this->termMonths = '12';
        $this->aroMode = 'NON_ARO';
        $this->authorizeOpen();
        $this->isOpen = true;
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->resetValidation();
    }

    #[Computed]
    /** @return Collection<int, Member> */
    public function members(): Collection
    {
        return Member::query()
            ->where('branch_id', $this->activeBranchId())
            ->where('approval_status', MemberApprovalStatus::APPROVED)
            ->orderBy('name')
            ->limit(200)
            ->get(['id', 'cif', 'name']);
    }

    #[Computed]
    /** @return Collection<int, SavingProduct> */
    public function products(): Collection
    {
        return SavingProduct::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'akad_type']);
    }

    public function save(): void
    {
        $this->authorizeOpen();

        $rules = [
            'memberId' => ['required', 'integer', 'exists:members,id'],
            'savingProductId' => ['required', 'integer', 'exists:saving_products,id'],
            'initialDeposit' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
        ];
        if ($this->isDeposito) {
            $rules['termMonths'] = ['required', 'integer', 'min:1', 'max:60'];
            $rules['aroMode'] = ['required', 'in:NON_ARO,ARO_POKOK,ARO_POKOK_BUNGA'];
        }

        $this->validate($rules, [], [
            'memberId' => 'anggota',
            'savingProductId' => 'produk simpanan',
            'initialDeposit' => 'setoran awal',
            'termMonths' => 'jangka waktu',
            'aroMode' => 'mode ARO',
        ]);

        try {
            $result = app(SavingAccountOpeningService::class)->open(
                branchId: $this->activeBranchId(),
                memberId: (int) $this->memberId,
                productId: (int) $this->savingProductId,
                initialDeposit: $this->initialDeposit,
                actorId: (int) auth()->id(),
                termMonths: $this->isDeposito ? (int) $this->termMonths : null,
                aroMode: $this->isDeposito ? $this->aroMode : null,
            );
        } catch (\Throwable $e) {
            report($e);
            $this->addError('initialDeposit', $e->getMessage());

            return;
        }

        $account = $result['account'];
        $msg = "Pengajuan pembukaan rekening {$account->account_number} berhasil dikirim dan menunggu persetujuan.";
        if ($result['bilyet_number']) {
            $msg .= " Nomor bilyet (draft): {$result['bilyet_number']}.";
        }
        session()->flash('saving-account-status', $msg);
        $this->isOpen = false;
        $this->dispatch('saving-account-saved');
    }

    private function authorizeOpen(): void
    {
        $branchId = $this->activeBranchId();
        $allowed = $branchId > 0 && app(ScopeAwareRbacService::class)->allows((int) auth()->id(), $branchId, 'saving.account.open');
        abort_unless($allowed, 403);
    }

    private function activeBranchId(): int
    {
        return (int) session(EnsureActiveBranchSelected::SESSION_KEY);
    }

    public function render(): View
    {
        return view('livewire.saving.account-form');
    }
}
