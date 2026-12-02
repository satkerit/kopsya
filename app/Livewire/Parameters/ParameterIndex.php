<?php

declare(strict_types=1);

namespace App\Livewire\Parameters;

use App\Domain\Parameter\Enums\ParameterRequestStatus;
use App\Domain\Parameter\Exceptions\ParameterApprovalDenied;
use App\Domain\Parameter\Exceptions\ParameterNotFound;
use App\Domain\Parameter\Models\ParameterChangeRequest;
use App\Domain\Parameter\Models\ParameterGroup;
use App\Domain\Parameter\Models\SystemParameter;
use App\Domain\Parameter\ParameterApprovalService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Parameter workbench: one tab per parameter group, a search box, the pending
 * maker-checker queue, and the audit-trail modal. All writes are delegated to
 * ParameterApprovalService (AGENTS.md §4).
 */
#[Layout('layouts.app')]
#[Title('Parameter Sistem')]
final class ParameterIndex extends Component
{
    use WithPagination;

    /** Group code currently shown; kept in the URL so a refresh keeps the tab. */
    #[Url(as: 'group', except: 'GENERAL')]
    public string $tab = 'GENERAL';

    #[Url(as: 'q', except: '')]
    public string $q = '';

    /** Parameter whose audit trail modal is open; null keeps it closed. */
    public ?int $auditParameterId = null;

    /** Pending request awaiting the approver's confirmation. */
    public ?int $confirmingRequestId = null;

    /** Pending request being rejected. */
    public ?int $rejectingRequestId = null;

    public string $rejectionReason = '';

    public function mount(): void
    {
        $this->authorize('viewAny', SystemParameter::class);
    }

    public function updatedTab(): void
    {
        $this->resetPage();
    }

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    /**
     * @return Collection<int, ParameterGroup>
     */
    #[Computed]
    public function groups(): Collection
    {
        return ParameterGroup::query()
            ->orderBy('sort_order')
            ->get(['id', 'code', 'name']);
    }

    /** @return LengthAwarePaginator<int, SystemParameter> */
    #[Computed]
    public function parameters(): LengthAwarePaginator
    {
        $needle = trim($this->q);

        return SystemParameter::query()
            ->with(['group:id,code,name', 'updatedBy:id,name'])
            ->whereHas('group', fn ($query) => $query->where('code', $this->tab))
            ->when($needle !== '', fn ($query) => $query->where(
                fn ($inner) => $inner
                    ->whereLike('param_key', "%{$needle}%")
                    ->orWhereLike('label', "%{$needle}%")
                    ->orWhereLike('description', "%{$needle}%")
            ))
            ->orderBy('param_key')
            ->paginate(15);
    }

    /**
     * @return Collection<int, ParameterChangeRequest>
     */
    #[Computed]
    public function pendingRequests(): Collection
    {
        if (! Gate::allows('approve', SystemParameter::class)) {
            return collect();
        }

        return ParameterChangeRequest::query()
            ->where('status', ParameterRequestStatus::PENDING)
            ->with([
                'parameter:id,param_key,label,data_type,current_value',
                'branch:id,code,name',
                'requestedBy:id,name',
            ])
            ->orderBy('requested_at')
            ->limit(50)
            ->get();
    }

    #[Computed]
    public function canApprove(): bool
    {
        return Gate::allows('approve', SystemParameter::class);
    }

    #[Computed]
    public function canRequest(): bool
    {
        return Gate::allows('request', SystemParameter::class);
    }

    /** The form lives in a sibling component, so refresh the queue on its success. */
    #[On('parameter-requested')]
    public function refreshQueue(): void
    {
        unset($this->pendingRequests);
    }

    public function openAudit(int $parameterId): void
    {
        $this->auditParameterId = $parameterId;
    }

    public function closeAudit(): void
    {
        $this->auditParameterId = null;
    }

    public function confirmApprove(int $requestId): void
    {
        $this->authorize('approve', SystemParameter::class);

        $this->rejectingRequestId = null;
        $this->rejectionReason = '';
        $this->confirmingRequestId = $requestId;
        $this->resetValidation();
    }

    public function cancelConfirmation(): void
    {
        $this->confirmingRequestId = null;
        $this->rejectingRequestId = null;
        $this->rejectionReason = '';
        $this->resetValidation();
    }

    public function approve(): void
    {
        $this->authorize('approve', SystemParameter::class);

        if ($this->confirmingRequestId === null) {
            return;
        }

        try {
            app(ParameterApprovalService::class)->approve(
                $this->confirmingRequestId,
                (int) auth()->id(),
                (string) (request()->ip() ?? '127.0.0.1'),
            );

            session()->flash('parameter-status', 'Perubahan parameter disetujui dan langsung berlaku.');
        } catch (ParameterApprovalDenied|ParameterNotFound $exception) {
            $this->addError('approval', $exception->getMessage());
        }

        $this->confirmingRequestId = null;
    }

    /**
     * Dipanggil dari dialog konfirmasi SweetAlert.
     */
    public function approveRequest(int $requestId): void
    {
        $this->confirmingRequestId = $requestId;
        $this->approve();
    }

    /**
     * Penolakan dari dialog SweetAlert yang meminta alasan.
     */
    public function rejectRequest(int $requestId, string $reason): void
    {
        $this->rejectingRequestId = $requestId;
        $this->rejectionReason = $reason;
        $this->reject();
    }

    public function startReject(int $requestId): void
    {
        $this->authorize('approve', SystemParameter::class);

        $this->confirmingRequestId = null;
        $this->rejectingRequestId = $requestId;
        $this->rejectionReason = '';
        $this->resetValidation();
    }

    public function reject(): void
    {
        $this->authorize('approve', SystemParameter::class);

        $this->validate(
            ['rejectionReason' => ['required', 'string', 'min:5', 'max:500']],
            [],
            ['rejectionReason' => 'alasan penolakan'],
        );

        if ($this->rejectingRequestId === null) {
            return;
        }

        try {
            app(ParameterApprovalService::class)->reject(
                $this->rejectingRequestId,
                (int) auth()->id(),
                $this->rejectionReason,
            );

            session()->flash('parameter-status', 'Pengajuan perubahan parameter ditolak.');
        } catch (ParameterApprovalDenied|ParameterNotFound $exception) {
            $this->addError('approval', $exception->getMessage());
        }

        $this->rejectingRequestId = null;
        $this->rejectionReason = '';
    }

    public function render(): View
    {
        return view('livewire.parameters.parameter-index');
    }
}
