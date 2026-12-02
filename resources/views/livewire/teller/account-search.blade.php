<div class="space-y-4">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div class="w-full sm:max-w-md">
            <label for="teller-account-search" class="mb-1.5 block text-xs font-medium text-ink-soft">Kata kunci</label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ink-soft">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                </span>
                <input
                    id="teller-account-search"
                    type="search"
                    wire:model.live.debounce.300ms="q"
                    placeholder="No. rekening, CIF, atau nama anggota..."
                    class="w-full rounded-md border border-hairline bg-surface py-2.5 pl-9 pr-3 text-sm text-ink placeholder:text-ink-soft/50 focus:border-accent focus:ring-1 focus:ring-accent/30"
                />
            </div>
        </div>
        <p class="text-xs text-ink-soft">
            <span wire:loading.remove wire:target="q,gotoPage,previousPage,nextPage">{{ $this->accounts->total() }} rekening ditemukan</span>
            <span wire:loading wire:target="q,gotoPage,previousPage,nextPage">Mencari...</span>
        </p>
    </div>

    <div wire:loading.attr="aria-busy">
        <x-ui.data-table caption="Hasil pencarian rekening simpanan anggota" density="compact">
            <x-slot:head>
                <tr>
                    <th scope="col" class="px-3 py-2.5">Rekening</th>
                    <th scope="col" class="px-3 py-2.5">Anggota</th>
                    <th scope="col" class="px-3 py-2.5 hidden sm:table-cell">Cabang</th>
                    <th scope="col" class="px-3 py-2.5 text-right">Saldo</th>
                    <th scope="col" class="px-3 py-2.5 text-right"><span class="sr-only">Aksi</span></th>
                </tr>
            </x-slot:head>

            <tr wire:loading.delay wire:target="q,gotoPage,previousPage,nextPage">
                <td colspan="5" class="px-3 py-6">
                    <x-ui.skeleton :lines="3" label="Mencari rekening..." />
                </td>
            </tr>

            @forelse ($this->accounts as $a)
                <tr wire:key="acc-{{ $a->id }}" wire:loading.remove wire:target="q,gotoPage,previousPage,nextPage" class="group">
                    <td class="px-3 py-2.5">
                        <div class="font-mono text-xs text-ink">{{ $a->account_number }}</div>
                        <div class="mt-0.5 text-xs text-ink-soft">{{ $a->product_name }}</div>
                    </td>
                    <td class="px-3 py-2.5">
                        <div class="text-sm text-ink">{{ $a->member_name }}</div>
                        <div class="mt-0.5 font-mono text-xs text-ink-soft">{{ $a->cif }}</div>
                    </td>
                    <td class="hidden whitespace-nowrap px-3 py-2.5 text-sm text-ink-soft sm:table-cell">{{ $a->branch_code }}</td>
                    <td class="whitespace-nowrap px-3 py-2.5 text-right text-sm">
                        <x-ui.money :amount="$a->balance" />
                    </td>
                    <td class="whitespace-nowrap px-3 py-2.5 text-right">
                        <x-ui.button type="button" variant="secondary" size="sm" wire:click="selectAccount({{ $a->id }})">
                            Pilih
                        </x-ui.button>
                    </td>
                </tr>
            @empty
                <tr wire:loading.remove wire:target="q,gotoPage,previousPage,nextPage">
                    <td colspan="5" class="px-3 py-10 text-center">
                        <p class="text-sm font-medium text-ink">Rekening tidak ditemukan</p>
                        <p class="mt-1 text-xs text-ink-soft">Coba kata kunci lain: nomor rekening, CIF, atau nama anggota.</p>
                    </td>
                </tr>
            @endforelse
        </x-ui.data-table>
    </div>

    <div>{{ $this->accounts->links() }}</div>
</div>
