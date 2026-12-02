<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Livewire\Concerns\HasBulkActions;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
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

#[Layout('layouts.app')]
#[Title('Manajemen User')]
final class UserIndex extends Component
{
    use HasBulkActions;
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function mount(): void
    {
        $this->authorize('viewAny', User::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[On('user-saved')]
    public function refreshList(): void
    {
        unset($this->users);
    }

    #[Computed]
    public function canManage(): bool
    {
        return Gate::allows('create', User::class);
    }

    protected function bulkModelClass(): string
    {
        return User::class;
    }

    protected function bulkRowsProperty(): string
    {
        return 'users';
    }

    protected function bulkLabel(): string
    {
        return 'user';
    }

    protected function bulkFlashKey(): string
    {
        return 'user-status';
    }

    protected function deleteBulkModel(Model $model): void
    {
        if ($model instanceof User) {
            $model->branchRoles()->delete();
        }

        $model->delete();
    }

    /** @return LengthAwarePaginator<int, User> */
    #[Computed]
    public function users(): LengthAwarePaginator
    {
        $needle = trim($this->search);

        return User::query()
            ->withCount('branchRoles')
            ->when($needle !== '', fn ($q) => $q->where(
                fn ($inner) => $inner
                    ->whereLike('name', "%{$needle}%")
                    ->orWhereLike('email', "%{$needle}%")
            ))
            ->orderBy('name')
            ->paginate(15);
    }

    public function delete(int $id): void
    {
        $user = User::query()->findOrFail($id);
        $this->authorize('delete', $user);

        try {
            $label = "{$user->name} ({$user->email})";
            DB::transaction(function () use ($user): void {
                $user->branchRoles()->delete();
                $user->delete();
            });
            session()->flash('user-status', "User {$label} berhasil dihapus.");
        } catch (QueryException $e) {
            if ($e->getCode() === '23503') {
                $this->addError('deletion', 'User tidak dapat dihapus karena masih memiliki data terkait.');
            } else {
                report($e);
                $this->addError('deletion', 'Gagal menghapus user. Silakan coba lagi.');
            }
        }

        unset($this->users);
    }

    public function render(): View
    {
        return view('livewire.admin.user-index');
    }
}
