<div class="space-y-6">
    <x-ui.page-header
        eyebrow="Akuntansi"
        title="Buku Besar"
        subtitle="Mutasi per akun COA dari jurnal yang telah diposting."
        :breadcrumbs="[['label' => 'Akuntansi'], ['label' => 'Buku Besar']]"
    />

    <x-ui.filter-bar label="Filter buku besar" :count="$this->entries->total()" count-label="baris">
        <x-ui.form-field label="Akun COA" for="ledger-account">
            <select
                id="ledger-account"
                wire:model.live="account"
                class="w-full rounded-md border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:border-accent"
            >
                <option value="">Semua akun</option>
                @foreach ($this->accounts as $a)
                    <option value="{{ $a->id }}">{{ $a->code }} — {{ $a->name }}</option>
                @endforeach
            </select>
        </x-ui.form-field>

        <x-ui.form-field label="Cabang" for="ledger-branch">
            <select
                id="ledger-branch"
                wire:model.live="branch"
                class="w-full rounded-md border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:border-accent"
            >
                <option value="">Semua cabang</option>
                @foreach ($this->branches as $b)
                    <option value="{{ $b->id }}">{{ $b->code }} — {{ $b->name }}</option>
                @endforeach
            </select>
        </x-ui.form-field>

        <x-ui.form-field label="Dari tanggal" for="ledger-from">
            <input
                id="ledger-from"
                type="date"
                wire:model.live="dateFrom"
                class="w-full rounded-md border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:border-accent"
            />
        </x-ui.form-field>

        <x-ui.form-field label="Sampai tanggal" for="ledger-to">
            <input
                id="ledger-to"
                type="date"
                wire:model.live="dateTo"
                class="w-full rounded-md border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:border-accent"
            />
        </x-ui.form-field>

        <x-slot:reset>
            <x-ui.button type="button" variant="link" size="sm" wire:click="resetFilters">
                Reset filter
            </x-ui.button>
        </x-slot:reset>
    </x-ui.filter-bar>

    <div wire:loading.attr="aria-busy">
        <x-ui.data-table caption="Mutasi buku besar per akun COA dengan kolom debit dan kredit">
            <x-slot:head>
                <tr>
                    <th scope="col" class="px-4 py-3">Tanggal</th>
                    <th scope="col" class="px-4 py-3">Jurnal</th>
                    <th scope="col" class="px-4 py-3">Akun</th>
                    <th scope="col" class="px-4 py-3">Cabang</th>
                    <th scope="col" class="px-4 py-3 text-right">Debit</th>
                    <th scope="col" class="px-4 py-3 text-right">Kredit</th>
                </tr>
            </x-slot:head>

            <tr wire:loading.delay wire:target="account,branch,dateFrom,dateTo,resetFilters,gotoPage,previousPage,nextPage">
                <td colspan="6" class="px-4 py-5">
                    <x-ui.skeleton :lines="4" label="Memuat mutasi…" />
                </td>
            </tr>

            @forelse ($this->entries as $e)
                <tr wire:key="jd-{{ $e->id }}-{{ $e->transaction_date }}" wire:loading.remove wire:target="account,branch,dateFrom,dateTo,resetFilters,gotoPage,previousPage,nextPage">
                    <td class="whitespace-nowrap px-4 py-3 text-sm text-ink-soft">
                        <x-ui.date :value="$e->transaction_date" />
                    </td>
                    <td class="px-4 py-3">
                        <div class="font-mono text-xs text-ink">{{ $e->journal_number }}</div>
                        <div class="mt-0.5 max-w-md truncate text-xs text-ink-soft" title="{{ $e->description }}">{{ $e->description }}</div>
                    </td>
                    <td class="px-4 py-3 text-sm text-ink-soft">
                        <span class="font-mono text-xs">{{ $e->coa_code }}</span> — {{ $e->coa_name }}
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-sm text-ink-soft">{{ $e->branch_name }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-right text-sm">
                        <x-ui.money :amount="$e->debit" tone="debit" />
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-right text-sm">
                        <x-ui.money :amount="$e->credit" tone="kredit" />
                    </td>
                </tr>
            @empty
                <tr wire:loading.remove wire:target="account,branch,dateFrom,dateTo,resetFilters,gotoPage,previousPage,nextPage">
                    <td colspan="6" class="px-4 py-10 text-center text-sm text-ink-soft">
                        Tidak ada mutasi pada rentang dan akun ini.
                    </td>
                </tr>
            @endforelse
        </x-ui.data-table>
    </div>

    <div>{{ $this->entries->links() }}</div>
</div>
