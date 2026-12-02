<?php

declare(strict_types=1);

namespace App\Livewire\Accounting;

use App\Domain\Accounting\Enums\CoaCategory;
use App\Domain\Accounting\Enums\NormalBalance;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Parameter\Enums\ParameterDataType;
use App\Domain\Parameter\Exceptions\ParameterApprovalDenied;
use App\Domain\Parameter\Exceptions\ParameterNotFound;
use App\Domain\Parameter\Models\SystemParameter;
use App\Domain\Parameter\ParameterApprovalService;
use App\Http\Middleware\EnsureActiveBranchSelected;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * COA Account workbench: list, search, and maker-checker queue for COA changes.
 * Follows AGENTS.md §3.C.2 Maker-Checker pattern and §4 Period Lock.
 */
#[Layout('layouts.app')]
#[Title('Manajemen Akun COA')]
final class CoaAccountIndex extends Component
{
    use WithPagination;

    #[Title('Daftar Akun COA')]
    #[Url(as: 'q', except: '')]
    public string $q = '';

    #[Url(as: 'category', except: '')]
    public string $category = '';

    #[Url(as: 'bal', except: '')]
    public string $bal = '';

    public ?int $auditCoaAccountId = null;

    public ?int $confirmingRequestId = null;

    public ?int $rejectingRequestId = null;

    public string $rejectionReason = '';

    public function mount(): void
    {
        $this->authorize('viewAny', CoaAccount::class);
    }

    public function updatedCategory(): void
    {
        $this->resetPage();
    }

    public function updatedBal(): void
    {
        $this->resetPage();
    }

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    /** @return LengthAwarePaginator<int, CoaAccount> */
    #[Computed]
    public function accounts(): LengthAwarePaginator
    {
        $query = CoaAccount::query();

        when($this->q, fn ($q) => $q->where(function ($inner) {
            $inner->where('code', 'like', "%{$this->q}%")
                ->orWhere('name', 'like', "%{$this->q}%");
        }));

        when($this->category, fn ($q) => $q->where('category', $this->category));

        when($this->bal, fn ($q) => $q->where('normal_balance', $this->bal));

        return $query->paginate(20);
    }

    /** @return Collection<int, CoaAccount> */
    #[Computed]
    public function categories(): Collection
    {
        return CoaCategory::cases();
    }

    /** @return Collection<int, NormalBalance> */
    #[Computed]
    public function normalBalances(): Collection
    {
        return NormalBalance::cases();
    }

    /** @return Collection<int, SystemParameter> */
    #[Computed]
    public function pendingRequests(): Collection
    {
        if (! Gate::allows('approve', CoaAccount::class)) {
            return collect();
        }

        return ParameterChangeRequest::query()
            ->where('status', 'PENDING')
            ->where('param_key', 'like', 'coa.%')
            ->with([
                'parameter:id,param_key,label,data_type,current_value',
                'requestedBy:id,name',
            ])
            ->orderBy('requested_at')
            ->limit(50)
            ->get();
    }

    #[Computed]
    public function canApprove(): bool
    {
        return Gate::allows('approve', CoaAccount::class);
    }

    #[Computed]
    public function canRequest(): bool
    {
        return Gate::allows('request', CoaAccount::class);
    }

    /** The form lives in a sibling component, so refresh the queue on its success. */
    #[On('coa-account-requested')]
    public function refreshQueue(): void
    {
        unset($this->pendingRequests);
    }

    public function openAudit(int $coaAccountId): void
    {
        $this->auditCoaAccountId = $coaAccountId;
    }

    public function closeAudit(): void
    {
        $this->auditCoaAccountId = null;
    }

    public function confirmApprove(int $requestId): void
    {
        $this->authorize('approve', CoaAccount::class);

        if ($this->confirmingRequestId === null) {
            return;
        }

        try {
            app(ParameterApprovalService::class)->approve(
                $this->confirmingRequestId,
                (int) auth()->id(),
                (string) (request()->ip() ?? '127.0.0.1')
            );

            session()->flash('parameter-status', 'Perubahan akun COA disetujui dan langsung berlaku.');
        } catch (ParameterApprovalDenied|ParameterNotFound $exception) {
            $this->addError('approval', $exception->getMessage());
        }

        $this->confirmingRequestId = null;
    }

    public function cancelConfirmation(): void
    {
        $this->confirmingRequestId = null;
        $this->rejectionReason = '';
    }

    public function startReject(int $requestId): void
    {
        $this->authorize('approve', CoaAccount::class);

        $this->confirmingRequestId = null;
        $this->rejectingRequestId = $requestId;
        $this->rejectionReason = '';
        $this->resetValidation();
    }

    public function reject(): void
    {
        $this->authorize('approve', CoaAccount::class);

        $this->validate(
            ['rejectionReason' => ['required', 'string', 'min:5', 'max:500']],
            [],
            ['rejectionReason' => 'alasan penolakan']
        );

        if ($this->rejectingRequestId === null) {
            return;
        }

        try {
            app(ParameterApprovalService::class)->reject(
                $this->rejectingRequestId,
                (int) auth()->id(),
                $this->rejectionReason
            );

            session()->flash('parameter-status', 'Pengajuan perubahan akun COA ditolak.');
        } catch (ParameterApprovalDenied|ParameterNotFound $exception) {
            $this->addError('approval', $exception->getMessage());
        }

        $this->rejectingRequestId = null;
        $this->rejectionReason = '';
    }

    public function render(): View
    {
        return view('livewire.accounting.coa-account-index');
    }
}