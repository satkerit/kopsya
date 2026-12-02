<div class="space-y-6">
    <x-ui.page-header title="Manajemen Cabang" subtitle="Kelola struktur cabang dan kode numerik untuk CIF (KKKNNNNN)">
        <x-slot:actions>
            @can('create', \App\Domain\Security\Models\Branch::class)
                <button type="button" wire:click="$dispatch('open-branch-form')" class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white hover:bg-accent-hover">
                    + Tambah Cabang
                </button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    @if (session()->has('branch-status'))
        <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('branch-status') }}</div>
    @endif

    @error('deletion')
        <div class="rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $message }}</div>
    @enderror

    <div class="rounded-md border border-slate-200 bg-white p-4">
        <label for="branch-search" class="sr-only">Cari cabang</label>
        <input id="branch-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Cari kode/nama cabang..." class="w-full max-w-sm rounded-md border border-slate-300 px-3 py-2 text-sm text-ink focus:border-accent" />
    </div>

    @if ($this->branches->isEmpty())
        <x-ui.empty-state title="Belum ada cabang" description="Tambah cabang baru atau ubah kata kunci pencarian." />
    @else
        <x-ui.data-table>
            <x-slot:head>
                <th class="w-10 px-4 py-3">
                    <x-ui.checkbox wire:model.live="selectAllOnPage" aria-label="Pilih semua cabang di halaman ini" />
                </th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Kode</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Kode Numerik (KKK)</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Nama</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Tipe</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Induk</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Aktif</th>
                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Aksi</th>
            </x-slot:head>

            @foreach ($this->branches as $branch)
                <tr @class(['hover:bg-slate-50', 'bulk-row-selected' => in_array($branch->id, $this->selectedIdList, true)]) wire:key="branch-{{ $branch->id }}">
                    <td class="px-4 py-3">
                        <x-ui.checkbox wire:model.live="selectedIds" value="{{ $branch->id }}" aria-label="Pilih cabang {{ $branch->code }}" />
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-ink">{{ $branch->code }}</td>
                    <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-ink">{{ $branch->branch_numeric_code ?? '-' }}</td>
                    <td class="px-4 py-3 text-sm text-ink">{{ $branch->name }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">{{ $branch->branch_type->value }}</td>
                    <td class="px-4 py-3 text-xs text-slate-600">{{ $branch->parent ? $branch->parent->code.' — '.$branch->parent->name : '-' }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">{{ $branch->is_active ? 'Ya' : 'Tidak' }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-right text-sm">
                        <div class="inline-flex items-center gap-2">
                            @can('update', $branch)
                                <button type="button" wire:click="$dispatch('open-branch-form', { branchId: {{ $branch->id }} })" class="text-xs font-medium text-slate-600 hover:text-ink">Ubah</button>
                            @endcan
                            @can('delete', $branch)
                                <x-ui.confirm-button
                                    action="delete({{ $branch->id }})"
                                    :title="'Hapus cabang '.$branch->code.'?'"
                                    :text="'Cabang '.$branch->name.' akan dihapus permanen. Data yang masih terhubung akan menolak penghapusan.'"
                                    confirm-text="Ya, hapus cabang"
                                    variant="danger"
                                >Hapus</x-ui.confirm-button>
                            @endcan
                        </div>
                    </td>
                </tr>
            @endforeach

            <x-slot:foot>
                <div class="px-4 py-3">{{ $this->branches->links() }}</div>
            </x-slot:foot>
        </x-ui.data-table>

        <x-ui.bulk-actions
            :count="$this->selectedCount"
            label="cabang"
            :has-status="$this->hasBulkStatus"
        />
    @endif

    <livewire:admin.branch-form />
</div>