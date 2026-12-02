<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Security\Models\Role;
use App\Livewire\Concerns\HasBulkActions;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Database\Eloquent\Model;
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

#[Layout('layouts.app')]
#[Title('Manajemen Role')]
final class RoleIndex extends Component
{
    use HasBulkActions;
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Role::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[On('role-saved')]
    public function refreshList(): void
    {
        unset($this->roles);
    }

    #[Computed]
    public function canManage(): bool
    {
        return Gate::allows('create', Role::class);
    }

    protected function bulkModelClass(): string
    {
        return Role::class;
    }

    protected function bulkRowsProperty(): string
    {
        return 'roles';
    }

    protected function bulkLabel(): string
    {
        return 'role';
    }

    protected function bulkFlashKey(): string
    {
        return 'role-status';
    }

    protected function deleteBulkModel(Model $model): void
    {
        if ($model instanceof Role) {
            $model->permissions()->detach();
        }

        $model->delete();
    }

    /** @return LengthAwarePaginator<int, Role> */
    #[Computed]
    public function roles(): LengthAwarePaginator
    {
        $needle = trim($this->search);

        return Role::query()
            ->withCount('permissions')
            ->when($needle !== '', fn ($q) => $q->where(
                fn ($inner) => $inner
                    ->whereLike('code', "%{$needle}%")
                    ->orWhereLike('name', "%{$needle}%")
            ))
            ->orderBy('code')
            ->paginate(15);
    }

    public function delete(int $id): void
    {
        $role = Role::query()->findOrFail($id);
        $this->authorize('delete', $role);

        try {
            $label = "{$role->code} - {$role->name}";
            DB::transaction(function () use ($role): void {
                $role->permissions()->detach();
                $role->delete();
            });
            session()->flash('role-status', "Role {$label} berhasil dihapus.");
        } catch (QueryException $e) {
            if ($e->getCode() === '23503') {
                $this->addError('deletion', 'Role tidak dapat dihapus karena masih digunakan oleh pengguna/cabang.');
            } else {
                report($e);
                $this->addError('deletion', 'Gagal menghapus role. Silakan coba lagi.');
            }
        }

        unset($this->roles);
    }

    public function render(): View
    {
        return view('livewire.admin.role-index');
    }
}
