<?php

declare(strict_types=1);

namespace App\Livewire\Financing;

use App\Domain\Financing\Enums\FinancingStatus;
use App\Domain\Financing\Models\FinancingAccount;
use App\Http\Middleware\EnsureActiveBranchSelected;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Antrian Persetujuan Pembiayaan')]
final class ApprovalQueue extends Component
{
    /** @var array<int, int|string> */
    public array $selectedIds = [];

    public bool $selectAllOnPage = false;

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
            ->where('status', FinancingStatus::SUBMITTED->value)
            ->orderBy('id')
            ->get();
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

    public function approve(int $accountId): void
    {
        $account = FinancingAccount::query()->findOrFail($accountId);

        $this->authorize('approve', $account);

        $this->markApproved($account);

        session()->flash('financing-approval-status', "Pengajuan {$account->account_number} disetujui.");
    }

    /**
     * Setujui banyak pengajuan sekaligus. Setiap baris tetap melewati policy
     * (cabang aktif, izin approve, maker-checker, dan limit approval).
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
            if (! Gate::allows('approve', $account)) {
                $skipped++;

                continue;
            }

            $this->markApproved($account);
            $approved++;
        }

        $message = "{$approved} pengajuan pembiayaan disetujui.";

        if ($skipped > 0) {
            $message .= " {$skipped} dilewati karena izin, maker-checker, atau limit approval.";
        }

        session()->flash('financing-approval-status', $message);

        $this->clearSelection();
    }

    private function markApproved(FinancingAccount $account): void
    {
        $account->update([
            'status' => FinancingStatus::APPROVED->value,
            'approved_by' => (int) auth()->id(),
        ]);

        unset($this->accounts);
    }

    /**
     * @param  array<int, int>  $ids
     * @return Collection<int, FinancingAccount>
     */
    private function accountsForSelection(array $ids): Collection
    {
        return FinancingAccount::query()
            ->where('branch_id', (int) session(EnsureActiveBranchSelected::SESSION_KEY))
            ->where('status', FinancingStatus::SUBMITTED->value)
            ->whereKey($ids)
            ->orderBy('id')
            ->get();
    }

    public function render(): View
    {
        return view('livewire.financing.approval-queue');
    }
}
