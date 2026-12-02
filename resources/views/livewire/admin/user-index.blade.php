<div class="space-y-6">
    <x-ui.page-header title="Manajemen User" subtitle="Kelola pengguna dan penugasan role per cabang">
        <x-slot:actions>
            @can('create', \App\Models\User::class)
                <button
                    type="button"
                    wire:click="$dispatch('open-user-form')"
                    class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white hover:bg-accent-hover"
                >
                    + Tambah User
                </button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    @if (session()->has('user-status'))
        <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('user-status') }}
        </div>
    @endif

    @error('deletion')
        <div class="rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            {{ $message }}
        </div>
    @enderror

    <div class="rounded-md border border-slate-200 bg-white p-4">
        <label for="user-search" class="sr-only">Cari user</label>
        <input
            id="user-search"
            type="search"
            wire:model.live.debounce.300ms="search"
            placeholder="Cari nama atau email..."
            class="w-full max-w-sm rounded-md border border-slate-300 px-3 py-2 text-sm text-ink focus:border-accent"
        />
    </div>

    @if ($this->users->isEmpty())
        <x-ui.empty-state title="Belum ada user" description="Tambah user baru atau ubah kata kunci pencarian." />
    @else
        <x-ui.data-table>
            <x-slot:head>
                <th class="w-10 px-4 py-3">
                    <x-ui.checkbox wire:model.live="selectAllOnPage" aria-label="Pilih semua user di halaman ini" />
                </th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Nama</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Email</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Penugasan Role</th>
                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Aksi</th>
            </x-slot:head>

            @foreach ($this->users as $user)
                <tr @class(['hover:bg-slate-50', 'bulk-row-selected' => in_array($user->id, $this->selectedIdList, true)]) wire:key="user-{{ $user->id }}">
                    <td class="px-4 py-3">
                        <x-ui.checkbox wire:model.live="selectedIds" value="{{ $user->id }}" aria-label="Pilih user {{ $user->name }}" />
                    </td>
                    <td class="px-4 py-3 text-sm font-medium text-ink">{{ $user->name }}</td>
                    <td class="px-4 py-3 text-sm text-slate-600">{{ $user->email }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-sm text-slate-600">{{ $user->branch_roles_count }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-right text-sm">
                        <div class="inline-flex items-center gap-2">
                            @can('update', $user)
                                <button type="button" wire:click="$dispatch('open-user-form', { userId: {{ $user->id }} })" class="text-xs font-medium text-slate-600 hover:text-ink">Ubah</button>
                            @endcan
                            @can('delete', $user)
                                <x-ui.confirm-button
                                    action="delete({{ $user->id }})"
                                    :title="'Hapus user '.$user->name.'?'"
                                    :text="'User '.$user->email.' akan dihapus permanen beserta penugasan role per cabang.'"
                                    confirm-text="Ya, hapus user"
                                    variant="danger"
                                >Hapus</x-ui.confirm-button>
                            @endcan
                        </div>
                    </td>
                </tr>
            @endforeach

            <x-slot:foot>
                <div class="px-4 py-3">{{ $this->users->links() }}</div>
            </x-slot:foot>
        </x-ui.data-table>

        <x-ui.bulk-actions
            :count="$this->selectedCount"
            label="user"
            :has-status="$this->hasBulkStatus"
        />
    @endif

    <livewire:admin.user-form />
</div>
