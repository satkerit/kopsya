<?php

declare(strict_types=1);

namespace App\Livewire\Saving;

use App\Domain\Saving\Models\SavingAccount;
use App\Domain\Saving\SavingAccountOpeningService;
use App\Domain\Security\ScopeAwareRbacService;
use App\Http\Middleware\EnsureActiveBranchSelected;
use App\Support\DbConstraint;
use App\Support\Money;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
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
#[Title('Rekening Simpanan')]
final class AccountIndex extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'type', except: '')]
    public string $typeFilter = '';

    public string $rejectionReason = '';

    /** @var array<int, int|string> */
    public array $selectedIds = [];

    public bool $selectAllOnPage = false;

    public function mount(): void
    {
        $branchId = $this->activeBranchId();
        $allowed = $branchId > 0 && app(ScopeAwareRbacService::class)->allows((int) auth()->id(), $branchId, 'saving.account.open');
        abort_unless($allowed, 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
    }

    #[On('saving-account-saved')]
    public function refreshList(): void
    {
        unset($this->accounts);
    }

    /** @return LengthAwarePaginator<int, SavingAccount> */
    #[Computed]
    public function accounts(): LengthAwarePaginator
    {
        $branchId = $this->activeBranchId();
        $needle = trim($this->search);
        $canCrossBranch = $branchId > 0 && app(ScopeAwareRbacService::class)->allows((int) auth()->id(), $branchId, 'security.cross_branch.approve');

        return SavingAccount::query()
            ->with(['member:id,name,cif', 'product:id,name,akad_type'])
            ->when(! $canCrossBranch, fn ($q) => $q->where('branch_id', $branchId))
            ->when($needle !== '', fn ($q) => $q->where(function ($inner) use ($needle): void {
                $inner->whereLike('account_number', "%{$needle}%")
                    ->orWhereLike('bilyet_number', "%{$needle}%")
                    ->orWhereHas('member', fn ($m) => $m->whereLike('name', "%{$needle}%")->orWhereLike('cif', "%{$needle}%"));
            }))
            ->when($this->typeFilter === 'DEPOSITO', fn ($q) => $q->whereNotNull('term_months'))
            ->when($this->typeFilter === 'REGULAR', fn ($q) => $q->whereNull('term_months'))
            ->latest('id')
            ->paginate(15);
    }

    /** @return array<int, int> */
    #[Computed]
    public function selectedIdList(): array
    {
        return array_values(array_unique(array_map(
            static fn (int|string $id): int => (int) $id,
            $this->selectedIds,
        )));
    }

    #[Computed]
    public function selectedCount(): int
    {
        return count($this->selectedIdList());
    }

    /** @return array<int, int> */
    #[Computed]
    public function pageSelectableIds(): array
    {
        return $this->accounts->pluck('id')->map(static fn (int|string $id): int => (int) $id)->all();
    }

    public function updatedSelectAllOnPage(bool $value): void
    {
        $this->selectedIds = $value ? $this->pageSelectableIds() : [];
    }

    public function updatedSelectedIds(): void
    {
        if (! $this->selectAllOnPage) {
            return;
        }

        $pageIds = $this->pageSelectableIds();
        $selected = array_map('intval', $this->selectedIds);

        sort($pageIds);
        sort($selected);

        $this->selectAllOnPage = $pageIds === $selected;
    }

    public function clearSelection(): void
    {
        $this->selectedIds = [];
        $this->selectAllOnPage = false;
        $this->resetErrorBag('bulk');
    }

    /**
     * Setujui banyak pengajuan pembukaan rekening sekaligus. Setiap baris tetap
     * diverifikasi ulang (izin cabang + maker-checker) sebelum diproses.
     */
    public function bulkApprove(): void
    {
        $ids = $this->selectedIdList();

        if ($ids === []) {
            return;
        }

        $approved = 0;
        $skipped = 0;

        foreach ($this->accountsForSelection($ids) as $account) {
            if (! $this->canApprove($account)) {
                $skipped++;

                continue;
            }

            try {
                app(SavingAccountOpeningService::class)->approve($account, (int) auth()->id());
                $approved++;
            } catch (RuntimeException) {
                $skipped++;
            }
        }

        $message = "{$approved} pengajuan rekening disetujui.";

        if ($skipped > 0) {
            $message .= " {$skipped} dilewati karena izin, maker-checker, atau status tidak sesuai.";
        }

        session()->flash('saving-account-status', $message);

        $this->clearSelection();
        unset($this->accounts);
    }

    /**
     * Tolak banyak pengajuan sekaligus. Alasan dikirim dari dialog SweetAlert.
     */
    public function bulkRejectWithReason(string $reason): void
    {
        $reason = trim($reason);

        if ($reason === '') {
            $this->addError('bulk', 'Alasan penolakan wajib diisi.');

            return;
        }

        $ids = $this->selectedIdList();

        if ($ids === []) {
            return;
        }

        $rejected = 0;
        $skipped = 0;

        foreach ($this->accountsForSelection($ids) as $account) {
            if (! $this->canApprove($account)) {
                $skipped++;

                continue;
            }

            try {
                app(SavingAccountOpeningService::class)->reject($account, (int) auth()->id(), $reason);
                $rejected++;
            } catch (RuntimeException) {
                $skipped++;
            }
        }

        $message = "{$rejected} pengajuan rekening ditolak.";

        if ($skipped > 0) {
            $message .= " {$skipped} dilewati karena izin, maker-checker, atau status tidak sesuai.";
        }

        session()->flash('saving-account-status', $message);

        $this->clearSelection();
        unset($this->accounts);
    }

    /**
     * Hapus massal dibatasi pada pengajuan yang belum disetujui dan belum bersaldo;
     * rekening aktif tidak pernah dihapus agar histori transaksi tetap utuh.
     */
    public function bulkDelete(): void
    {
        $ids = $this->selectedIdList();

        if ($ids === []) {
            return;
        }

        $deleted = 0;
        $skipped = 0;

        foreach ($this->accountsForSelection($ids) as $account) {
            if (($account->approval_status ?? 'APPROVED') !== 'PENDING_APPROVAL'
                || Money::cmp((string) $account->balance, '0.00') !== 0) {
                $skipped++;

                continue;
            }

            try {
                DB::transaction(fn () => $account->delete());
                $deleted++;
            } catch (QueryException $e) {
                if (! DbConstraint::isForeignKeyViolation($e)) {
                    report($e);
                }

                $skipped++;
            }
        }

        $message = "{$deleted} pengajuan rekening dihapus.";

        if ($skipped > 0) {
            $message .= " {$skipped} dilewati karena sudah aktif, bersaldo, atau memiliki data terkait.";
        }

        session()->flash('saving-account-status', $message);

        $this->clearSelection();
        unset($this->accounts);
    }

    /** @param array<int, int> $ids */
    private function accountsForSelection(array $ids): iterable
    {
        $branchId = $this->activeBranchId();
        $canCrossBranch = $branchId > 0 && app(ScopeAwareRbacService::class)->allows((int) auth()->id(), $branchId, 'security.cross_branch.approve');

        return SavingAccount::query()
            ->when(! $canCrossBranch, fn ($q) => $q->where('branch_id', $branchId))
            ->whereKey($ids)
            ->orderBy('id')
            ->get();
    }

    public function approve(int $id): void
    {
        $account = $this->findAccount($id);
        $this->authorizeApprove($account);

        try {
            app(SavingAccountOpeningService::class)->approve($account, (int) auth()->id());
            session()->flash('saving-account-status', "Rekening {$account->account_number} disetujui.");
        } catch (RuntimeException $e) {
            $this->addError('approval', $e->getMessage());
        }

        unset($this->accounts);
    }

    /**
     * Alasan dari dialog SweetAlert diteruskan ke service penolakan.
     */
    public function rejectWithReason(int $id, string $reason): void
    {
        $this->rejectionReason = $reason;
        $this->reject($id);
    }

    public function reject(int $id): void
    {
        $account = $this->findAccount($id);
        $this->authorizeApprove($account);

        try {
            app(SavingAccountOpeningService::class)->reject($account, (int) auth()->id(), $this->rejectionReason);
            session()->flash('saving-account-status', "Pengajuan rekening {$account->account_number} ditolak.");
        } catch (RuntimeException $e) {
            $this->addError('approval', $e->getMessage());
        }

        $this->rejectionReason = '';
        unset($this->accounts);
    }

    private function findAccount(int $id): SavingAccount
    {
        $branchId = $this->activeBranchId();
        $canCrossBranch = $branchId > 0 && app(ScopeAwareRbacService::class)->allows((int) auth()->id(), $branchId, 'security.cross_branch.approve');

        return SavingAccount::query()
            ->when(! $canCrossBranch, fn ($q) => $q->where('branch_id', $branchId))
            ->findOrFail($id);
    }

    private function authorizeApprove(SavingAccount $account): void
    {
        abort_unless($this->canApprove($account), 403);
        abort_unless(($account->approval_status ?? 'APPROVED') === 'PENDING_APPROVAL', 403);
    }

    /**
     * Pemeriksaan izin tanpa abort agar dapat dipakai per baris pada aksi massal.
     */
    private function canApprove(SavingAccount $account): bool
    {
        $userId = (int) auth()->id();
        $activeBranchId = $this->activeBranchId();
        $rbac = app(ScopeAwareRbacService::class);

        $sameBranch = $activeBranchId === (int) $account->branch_id;
        $canApprove = $rbac->allows($userId, $activeBranchId, 'saving.account.approve');
        $crossBranch = $rbac->allows($userId, $activeBranchId, 'security.cross_branch.approve');

        return ($sameBranch && $canApprove) || $crossBranch;
    }

    private function activeBranchId(): int
    {
        return (int) session(EnsureActiveBranchSelected::SESSION_KEY);
    }

    public function render(): View
    {
        return view('livewire.saving.account-index');
    }
}
