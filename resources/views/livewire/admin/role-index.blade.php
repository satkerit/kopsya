<div class="space-y-6">
    <x-ui.page-header title="Manajemen Role" subtitle="Kelola role dan permission akses sistem">
        <x-slot:actions>
            @can('create', \App\Domain\Security\Models\Role::class)
                <button
                    type="button"
                    wire:click="$dispatch('open-role-form')"
                    class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white hover:bg-accent-hover"
                >
                    + Tambah Role
                </button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    @if (session()->has('role-status'))
        <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('role-status') }}
        </div>
    @endif

    @error('deletion')
        <div class="rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            {{ $message }}
        </div>
    @enderror

    <div class="rounded-md border border-slate-200 bg-white p-4">
        <label for="role-search" class="sr-only">Cari role</label>
        <input
            id="role-search"
            type="search"
            wire:model.live.debounce.300ms="search"
            placeholder="Cari kode atau nama role..."
            class="w-full max-w-sm rounded-md border border-slate-300 px-3 py-2 text-sm text-ink focus:border-accent"
        />
    </div>

    @if ($this->roles->isEmpty())
        <x-ui.empty-state title="Belum ada role" description="Tambah role baru atau ubah kata kunci pencarian." />
    @else
        <x-ui.data-table>
            <x-slot:head>
                <th class="w-10 px-4 py-3">
                    <x-ui.checkbox wire:model.live="selectAllOnPage" aria-label="Pilih semua role di halaman ini" />
                </th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Kode</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Nama</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Batas Approval</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Permission</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Aksi</th>
            </x-slot:head>

            @foreach ($this->roles as $role)
                <tr @class(['hover:bg-slate-50', 'bulk-row-selected' => in_array($role->id, $this->selectedIdList, true)]) wire:key="role-{{ $role->id }}">
                    <td class="px-4 py-3">
                        <x-ui.checkbox wire:model.live="selectedIds" value="{{ $role->id }}" aria-label="Pilih role {{ $role->code }}" />
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 font-mono text-sm text-ink">{{ $role->code }}</td>
                    <td class="px-4 py-3 text-sm text-ink">{{ $role->name }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-sm tabular-nums text-slate-600">{{ $role->max_approval_limit }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-sm text-slate-600">{{ $role->permissions_count }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-sm">
                        @if ($role->is_system_locked)
                            <x-ui.status-badge variant="warning">TERKUNCI</x-ui.status-badge>
                        @else
                            <x-ui.status-badge variant="neutral">NORMAL</x-ui.status-badge>
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-right text-sm">
                        <div class="inline-flex items-center gap-2">
                            @can('update', $role)
                                <button type="button" wire:click="$dispatch('open-role-form', { roleId: {{ $role->id }} })" class="text-xs font-medium text-slate-600 hover:text-ink">Ubah</button>
                            @endcan
                            @can('delete', $role)
                                <x-ui.confirm-button
                                    action="delete({{ $role->id }})"
                                    :title="'Hapus role '.$role->code.'?'"
                                    :text="'Role '.$role->name.' akan dihapus permanen beserta tautan permission-nya.'"
                                    confirm-text="Ya, hapus role"
                                    variant="danger"
                                >Hapus</x-ui.confirm-button>
                            @endcan
                        </div>
                    </td>
                </tr>
            @endforeach

            <x-slot:foot>
                <div class="px-4 py-3">{{ $this->roles->links() }}</div>
            </x-slot:foot>
        </x-ui.data-table>

        <x-ui.bulk-actions
            :count="$this->selectedCount"
            label="role"
            :has-status="$this->hasBulkStatus"
        />
    @endif

    <livewire:admin.role-form />
</div>
