<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Security\Models\Branch;
use App\Livewire\Concerns\HasBulkActions;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Manajemen Cabang')]
final class BranchIndex extends Component
{
    use HasBulkActions;
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Branch::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[On('branch-saved')]
    public function refreshList(): void
    {
        unset($this->branches);
    }

    #[Computed]
    public function canManage(): bool
    {
        return Gate::allows('create', Branch::class);
    }

    protected function bulkModelClass(): string
    {
        return Branch::class;
    }

    protected function bulkRowsProperty(): string
    {
        return 'branches';
    }

    protected function bulkLabel(): string
    {
        return 'cabang';
    }

    protected function bulkStatusColumn(): ?string
    {
        return 'is_active';
    }

    protected function bulkFlashKey(): string
    {
        return 'branch-status';
    }

    /** @return LengthAwarePaginator<int, Branch> */
    #[Computed]
    public function branches(): LengthAwarePaginator
    {
        $needle = trim($this->search);

        return Branch::query()
            ->with('parent:id,code,name')
            ->when($needle !== '', fn ($q) => $q->where(
                fn ($inner) => $inner
                    ->whereLike('code', "%{$needle}%")
                    ->orWhereLike('branch_numeric_code', "%{$needle}%")
                    ->orWhereLike('name', "%{$needle}%")
            ))
            ->orderBy('code')
            ->paginate(15);
    }

    public function delete(int $id): void
    {
        $branch = Branch::query()->findOrFail($id);
        $this->authorize('delete', $branch);

        try {
            $label = "{$branch->code} - {$branch->name}";
            $branch->delete();
            session()->flash('branch-status', "Cabang {$label} berhasil dihapus.");
        } catch (QueryException $e) {
            if ($e->getCode() === '23503') {
                $this->addError('deletion', 'Cabang tidak dapat dihapus karena masih memiliki data terkait.');
            } else {
                report($e);
                $this->addError('deletion', 'Gagal menghapus cabang. Silakan coba lagi.');
            }
        }

        unset($this->branches);
    }

    public function render(): View
    {
        return view('livewire.admin.branch-index');
    }
}
