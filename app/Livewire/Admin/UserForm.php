<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Security\Models\Branch;
use App\Domain\Security\Models\Role;
use App\Domain\Security\Models\UserBranchRole;
use App\Http\Middleware\EnsureActiveBranchSelected;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

final class UserForm extends Component
{
    public bool $isOpen = false;

    public ?int $userId = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    /** @var array<int, array{branch_id: string, role_id: string, valid_from: string, valid_until: string, is_default: bool}> */
    public array $assignments = [];

    #[On('open-user-form')]
    public function openForm(?int $userId = null): void
    {
        $this->resetValidation();
        $this->userId = $userId;
        $this->password = '';

        if ($userId !== null) {
            $user = User::query()->with('branchRoles')->findOrFail($userId);
            $this->authorize('update', $user);

            $this->name = $user->name;
            $this->email = $user->email;
            $this->assignments = $user->branchRoles->map(fn (UserBranchRole $r) => [
                'branch_id' => (string) $r->branch_id,
                'role_id' => (string) $r->role_id,
                'valid_from' => $r->valid_from?->toDateString() ?? now()->toDateString(),
                'valid_until' => $r->valid_until?->toDateString() ?? '',
                'is_default' => (bool) $r->is_default,
            ])->values()->all();
        } else {
            $this->authorize('create', User::class);

            $this->name = '';
            $this->email = '';
            $this->assignments = [];
        }

        $this->isOpen = true;
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->resetValidation();
    }

    /** @return Collection<int, Branch> */
    #[Computed]
    public function branches(): Collection
    {
        return Branch::query()->orderBy('code')->get(['id', 'code', 'name']);
    }

    /** @return Collection<int, Role> */
    #[Computed]
    public function roles(): Collection
    {
        return Role::query()->orderBy('code')->get(['id', 'code', 'name']);
    }

    public function addAssignment(): void
    {
        $defaultBranch = (string) (session(EnsureActiveBranchSelected::SESSION_KEY) ?? '');
        $defaultRole = (string) ($this->roles->first()?->id ?? '');

        $this->assignments[] = [
            'branch_id' => $defaultBranch,
            'role_id' => $defaultRole,
            'valid_from' => now()->toDateString(),
            'valid_until' => '',
            'is_default' => false,
        ];
    }

    public function removeAssignment(int $index): void
    {
        unset($this->assignments[$index]);
        $this->assignments = array_values($this->assignments);
    }

    public function save(): void
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->userId)],
            'password' => [$this->userId === null ? 'required' : 'nullable', 'string', 'min:8'],
            'assignments' => ['array'],
            'assignments.*.branch_id' => ['required', 'integer', 'exists:branches,id'],
            'assignments.*.role_id' => ['required', 'integer', 'exists:roles,id'],
            'assignments.*.valid_from' => ['required', 'date'],
            'assignments.*.valid_until' => ['nullable', 'date', 'after_or_equal:assignments.*.valid_from'],
            'assignments.*.is_default' => ['boolean'],
        ];

        $this->validate($rules, [], [
            'name' => 'nama',
            'email' => 'email',
            'password' => 'password',
            'assignments.*.branch_id' => 'cabang',
            'assignments.*.role_id' => 'role',
            'assignments.*.valid_from' => 'berlaku dari',
            'assignments.*.valid_until' => 'berlaku sampai',
        ]);

        try {
            DB::transaction(function (): void {
                if ($this->userId !== null) {
                    $user = User::query()->findOrFail($this->userId);
                    $this->authorize('update', $user);

                    $data = ['name' => $this->name, 'email' => $this->email];
                    if (trim($this->password) !== '') {
                        $data['password'] = $this->password;
                    }
                    $user->update($data);
                } else {
                    $this->authorize('create', User::class);
                    $user = User::query()->create([
                        'name' => $this->name,
                        'email' => $this->email,
                        'password' => $this->password,
                    ]);
                }

                $user->branchRoles()->delete();
                foreach ($this->assignments as $assignment) {
                    UserBranchRole::query()->create([
                        'user_id' => $user->id,
                        'branch_id' => (int) $assignment['branch_id'],
                        'role_id' => (int) $assignment['role_id'],
                        'is_default' => (bool) ($assignment['is_default'] ?? false),
                        'valid_from' => $assignment['valid_from'],
                        'valid_until' => $assignment['valid_until'] !== '' ? $assignment['valid_until'] : null,
                    ]);
                }

                session()->flash('user-status', "User {$user->name} berhasil disimpan.");
            });
        } catch (QueryException $e) {
            if ($e->getCode() === '23505') {
                $this->addError('email', 'Email sudah digunakan.');
            } else {
                report($e);
                $this->addError('email', 'Gagal menyimpan user. Silakan coba lagi.');
            }

            return;
        }

        $this->isOpen = false;
        $this->dispatch('user-saved');
    }

    public function render(): View
    {
        return view('livewire.admin.user-form');
    }
}
