<div class="space-y-6">
    <x-ui.page-header title="Produk Simpanan" subtitle="Kelola master produk simpanan syariah">
        <x-slot:actions>
            @can('create', \App\Domain\Saving\Models\SavingProduct::class)
                <button
                    type="button"
                    wire:click="$dispatch('open-saving-product-form')"
                    class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white hover:bg-accent-hover"
                >
                    + Tambah Produk
                </button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    @if (session()->has('product-status'))
        <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('product-status') }}
        </div>
    @endif

    @error('deletion')
        <div class="rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            {{ $message }}
        </div>
    @enderror

    <div class="rounded-md border border-slate-200 bg-white p-4">
        <label for="saving-product-search" class="sr-only">Cari produk</label>
        <input
            id="saving-product-search"
            type="search"
            wire:model.live.debounce.300ms="search"
            placeholder="Cari kode atau nama produk..."
            class="w-full max-w-sm rounded-md border border-slate-300 px-3 py-2 text-sm text-ink focus:border-accent"
        />
    </div>

    @if ($this->products->isEmpty())
        <x-ui.empty-state title="Belum ada produk simpanan" description="Tambah produk simpanan baru atau ubah kata kunci pencarian." />
    @else
        <x-ui.data-table>
            <x-slot:head>
                <th class="w-10 px-4 py-3">
                    <x-ui.checkbox wire:model.live="selectAllOnPage" aria-label="Pilih semua produk di halaman ini" />
                </th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Kode</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Nama</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Akad</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Nisbah</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Aksi</th>
            </x-slot:head>

            @foreach ($this->products as $product)
                <tr @class(['hover:bg-slate-50', 'bulk-row-selected' => in_array($product->id, $this->selectedIdList, true)]) wire:key="saving-product-{{ $product->id }}">
                    <td class="px-4 py-3">
                        <x-ui.checkbox wire:model.live="selectedIds" value="{{ $product->id }}" aria-label="Pilih produk {{ $product->code }}" />
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 font-mono text-sm text-ink">{{ $product->code }}</td>
                    <td class="px-4 py-3 text-sm text-ink">{{ $product->name }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-sm text-slate-600">{{ str_replace('_', ' ', $product->akad_type->value) }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-sm text-slate-600">
                        @if ($product->akad_type->value === 'WADIAH')
                            —
                        @else
                            {{ $product->nisbah_member }}% / {{ $product->nisbah_coop }}%
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-sm">
                        @if ($product->is_active)
                            <x-ui.status-badge variant="success">AKTIF</x-ui.status-badge>
                        @else
                            <x-ui.status-badge variant="neutral">NONAKTIF</x-ui.status-badge>
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-right text-sm">
                        <div class="inline-flex items-center gap-2">
                            @can('update', $product)
                                <button type="button" wire:click="$dispatch('open-saving-product-form', { productId: {{ $product->id }} })" class="text-xs font-medium text-slate-600 hover:text-ink">Ubah</button>
                            @endcan
                            @can('delete', $product)
                                <x-ui.confirm-button
                                    action="delete({{ $product->id }})"
                                    :title="'Hapus produk '.$product->code.'?'"
                                    :text="'Produk simpanan '.$product->name.' akan dihapus permanen. Rekening yang masih memakainya akan menolak penghapusan.'"
                                    confirm-text="Ya, hapus produk"
                                    variant="danger"
                                >Hapus</x-ui.confirm-button>
                            @endcan
                        </div>
                    </td>
                </tr>
            @endforeach

            <x-slot:foot>
                <div class="px-4 py-3">{{ $this->products->links() }}</div>
            </x-slot:foot>
        </x-ui.data-table>

        <x-ui.bulk-actions
            :count="$this->selectedCount"
            label="produk simpanan"
            :has-status="$this->hasBulkStatus"
        />
    @endif

    <livewire:saving.product-form />
</div>
