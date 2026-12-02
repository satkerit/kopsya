<?php

declare(strict_types=1);

namespace App\Livewire\Member;

use App\Domain\Member\Enums\MemberApprovalStatus;
use App\Domain\Member\Enums\MemberStatus;
use App\Domain\Member\MembershipService;
use App\Domain\Member\Models\Member;
use App\Domain\Parameter\ParameterService;
use App\Domain\Security\ScopeAwareRbacService;
use App\Http\Middleware\EnsureActiveBranchSelected;
use App\Livewire\Concerns\HasBulkActions;
use App\Support\DbConstraint;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

#[Layout('layouts.app')]
#[Title('Manajemen Anggota (CIF)')]
final class MemberIndex extends Component
{
    use HasBulkActions;
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'status', except: '')]
    public string $statusFilter = '';

    #[Url(as: 'approval', except: '')]
    public string $approvalFilter = '';

    public string $rejectionReason = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Member::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedApprovalFilter(): void
    {
        $this->resetPage();
    }

    #[On('member-saved')]
    public function refreshList(): void
    {
        unset($this->members);
    }

    #[Computed]
    public function canCreate(): bool
    {
        return Gate::allows('create', Member::class);
    }

    protected function bulkModelClass(): string
    {
        return Member::class;
    }

    protected function bulkRowsProperty(): string
    {
        return 'members';
    }

    protected function bulkLabel(): string
    {
        return 'anggota';
    }

    protected function bulkFlashKey(): string
    {
        return 'member-status';
    }

    /** @return LengthAwarePaginator<int, Member> */
    #[Computed]
    public function members(): LengthAwarePaginator
    {
        $needle = trim($this->search);
        $branchId = $this->activeBranchId();
        $canCrossBranch = $branchId > 0 && app(ScopeAwareRbacService::class)->allows((int) auth()->id(), $branchId, 'security.cross_branch.approve');

        return Member::query()
            ->with(['branch:id,code,name'])
            ->when(! $canCrossBranch, fn ($q) => $q->where('branch_id', $branchId))
            ->when($needle !== '', fn ($q) => $q->where(
                fn ($inner) => $inner
                    ->whereLike('cif', "%{$needle}%")
                    ->orWhereLike('name', "%{$needle}%")
            ))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->approvalFilter !== '', fn ($q) => $q->where('approval_status', $this->approvalFilter))
            ->latest('id')
            ->paginate(15);
    }

    public function approve(int $memberId): void
    {
        $member = $this->findMember($memberId);
        $this->authorize('approve', $member);

        $actorId = (int) auth()->id();
        $makerId = (int) ($member->submitted_by ?? $member->created_by);
        if ($actorId === $makerId) {
            $this->addError('approval', 'Maker tidak boleh menyetujui data anggota yang diajukan sendiri.');

            return;
        }

        $member->update([
            'approval_status' => MemberApprovalStatus::APPROVED,
            'approved_by' => $actorId,
            'approved_at' => now(),
            'rejection_reason' => null,
        ]);

        session()->flash('member-status', "Data anggota {$member->name} ({$member->cif}) disetujui.");
        unset($this->members);
    }

    /**
     * Penolakan dikirim dari dialog SweetAlert yang meminta alasan.
     */
    public function rejectWithReason(int $memberId, string $reason): void
    {
        $this->rejectionReason = $reason;
        $this->reject($memberId);
    }

    public function reject(int $memberId): void
    {
        $member = $this->findMember($memberId);
        $this->authorize('approve', $member);

        $actorId = (int) auth()->id();
        $makerId = (int) ($member->submitted_by ?? $member->created_by);
        if ($actorId === $makerId) {
            $this->addError('approval', 'Maker tidak boleh menolak/memproses pengajuan sendiri.');

            return;
        }

        $reason = trim($this->rejectionReason);
        if ($reason === '') {
            $this->addError('rejectionReason', 'Alasan penolakan wajib diisi.');

            return;
        }

        $member->update([
            'approval_status' => MemberApprovalStatus::REJECTED,
            'approved_by' => $actorId,
            'approved_at' => now(),
            'rejection_reason' => $reason,
        ]);

        session()->flash('member-status', "Pengajuan anggota {$member->name} ({$member->cif}) ditolak.");
        $this->rejectionReason = '';
        unset($this->members);
    }

    public function activate(int $memberId): void
    {
        $member = $this->findMember($memberId);
        $this->authorize('activate', $member);

        $actorId = (int) auth()->id();
        if ($actorId === (int) $member->created_by) {
            $this->addError('activation', 'Maker tidak boleh mengaktifkan anggota yang didaftarkannya sendiri.');

            return;
        }

        $params = app(ParameterService::class);
        $pokok = (string) $params->get('member.simpanan_pokok_amount', (int) $member->branch_id, '100000.00');
        $wajib = (string) $params->get('member.simpanan_wajib_amount', (int) $member->branch_id, '50000.00');

        try {
            app(MembershipService::class)->activate(
                member: $member,
                simpananPokok: $pokok,
                simpananWajib: $wajib,
                transactionDate: now()->toDateString(),
                actorId: $actorId,
            );
            session()->flash('member-status', "Anggota {$member->name} ({$member->cif}) berhasil diaktifkan.");
        } catch (RuntimeException $e) {
            $this->addError('activation', $e->getMessage());
        }

        unset($this->members);
    }

    public function delete(int $memberId): void
    {
        $member = $this->findMember($memberId);
        $this->authorize('delete', $member);

        try {
            $label = "{$member->name} ({$member->cif})";
            DB::transaction(fn () => $member->delete());
            session()->flash('member-status', "Calon anggota {$label} berhasil dihapus.");
        } catch (QueryException $e) {
            if (DbConstraint::isForeignKeyViolation($e)) {
                $this->addError('deletion', 'Anggota tidak dapat dihapus karena sudah memiliki data terkait.');
            } else {
                report($e);
                $this->addError('deletion', 'Gagal menghapus anggota. Silakan coba lagi.');
            }
        }

        unset($this->members);
    }

    private function findMember(int $memberId): Member
    {
        $branchId = $this->activeBranchId();
        $canCrossBranch = $branchId > 0 && app(ScopeAwareRbacService::class)->allows((int) auth()->id(), $branchId, 'security.cross_branch.approve');

        return Member::query()
            ->when(! $canCrossBranch, fn ($q) => $q->where('branch_id', $branchId))
            ->findOrFail($memberId);
    }

    private function activeBranchId(): int
    {
        return (int) session(EnsureActiveBranchSelected::SESSION_KEY);
    }

    public function render(): View
    {
        return view('livewire.member.member-index', [
            'statuses' => MemberStatus::cases(),
            'approvalStatuses' => MemberApprovalStatus::cases(),
        ]);
    }
}
