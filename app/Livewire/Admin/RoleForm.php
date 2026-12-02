<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Security\Models\Permission;
use App\Domain\Security\Models\Role;
use App\Domain\Security\Models\UserBranchRole;
use App\Domain\Security\ScopeAwareRbacService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

final class RoleForm extends Component
{
    public bool $isOpen = false;

    public ?int $roleId = null;

    public string $code = '';

    public string $name = '';

    public string $maxApprovalLimit = '0.00';

    public bool $isSystemLocked = false;

    /** @var list<int> */
    public array $selectedPermissions = [];

    #[On('open-role-form')]
    public function openForm(?int $roleId = null): void
    {
        $this->resetValidation();
        $this->roleId = $roleId;

        if ($roleId !== null) {
            $role = Role::query()->with('permissions:id')->findOrFail($roleId);
            $this->authorize('update', $role);

            $this->code = $role->code;
            $this->name = $role->name;
            $this->maxApprovalLimit = (string) $role->max_approval_limit;
            $this->isSystemLocked = (bool) $role->is_system_locked;
            $this->selectedPermissions = $role->permissions->pluck('id')->map(fn ($id) => (int) $id)->all();
        } else {
            $this->authorize('create', Role::class);

            $this->code = '';
            $this->name = '';
            $this->maxApprovalLimit = '0.00';
            $this->isSystemLocked = false;
            $this->selectedPermissions = [];
        }

        $this->isOpen = true;
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->resetValidation();
    }

    /** @return Collection<string, Collection<int, Permission>> */
    #[Computed]
    public function permissionGroups(): Collection
    {
        return Permission::query()
            ->orderBy('module')
            ->orderBy('code')
            ->get(['id', 'module', 'code', 'name', 'is_critical'])
            ->groupBy('module');
    }

    public function save(): void
    {
        $this->validate([
            'code' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9_]+$/', Rule::unique('roles', 'code')->ignore($this->roleId)],
            'name' => ['required', 'string', 'max:100'],
            'maxApprovalLimit' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
            'selectedPermissions' => ['array'],
            'selectedPermissions.*' => ['integer', 'exists:permissions,id'],
        ], [], [
            'code' => 'kode role',
            'name' => 'nama role',
            'maxApprovalLimit' => 'batas approval',
            'selectedPermissions' => 'permission',
        ]);

        try {
            DB::transaction(function (): void {
                $payload = [
                    'code' => trim($this->code),
                    'name' => trim($this->name),
                    'max_approval_limit' => bcadd($this->maxApprovalLimit, '0', 2),
                ];

                if ($this->roleId !== null) {
                    $role = Role::query()->findOrFail($this->roleId);
                    $this->authorize('update', $role);

                    if ($role->is_system_locked) {
                        $payload['code'] = $role->code;
                        $payload['is_system_locked'] = true;
                    } else {
                        $payload['is_system_locked'] = false;
                    }

                    $role->update($payload);
                    $role->permissions()->sync($this->selectedPermissions);
                    $this->flushRolePermissionCache((int) $role->id);
                    session()->flash('role-status', "Role {$role->code} diperbarui.");
                } else {
                    $this->authorize('create', Role::class);
                    $payload['is_system_locked'] = false;
                    $role = Role::query()->create($payload);
                    $role->permissions()->sync($this->selectedPermissions);
                    $this->flushRolePermissionCache((int) $role->id);
                    session()->flash('role-status', "Role {$role->code} berhasil dibuat.");
                }
            });
        } catch (QueryException $e) {
            if ($e->getCode() === '23505') {
                $this->addError('code', 'Kode role sudah digunakan.');
            } else {
                report($e);
                $this->addError('code', 'Gagal menyimpan role. Silakan coba lagi.');
            }

            return;
        }

        $this->isOpen = false;
        $this->dispatch('role-saved');
    }

    private function flushRolePermissionCache(int $roleId): void
    {
        $rbac = app(ScopeAwareRbacService::class);

        UserBranchRole::query()
            ->where('role_id', $roleId)
            ->get(['user_id', 'branch_id'])
            ->each(fn (UserBranchRole $assignment) => $rbac->flush((int) $assignment->user_id, (int) $assignment->branch_id));
    }

    public function render(): View
    {
        return view('livewire.admin.role-form');
    }
}
