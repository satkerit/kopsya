<div class="space-y-6">
    <x-ui.page-header
        eyebrow="Akuntansi"
        title="Jurnal Umum"
        subtitle="Daftar jurnal per cabang dengan filter dan pengajuan pembalik (reversal)."
        :breadcrumbs="[['label' => 'Akuntansi'], ['label' => 'Jurnal Umum']]"
    />

    @if (session('journal-status'))
        <div role="status" class="rounded-md border border-success/25 bg-success/10 px-4 py-3 text-sm text-success">
            {{ session('journal-status') }}
        </div>
    @endif

    <x-ui.filter-bar label="Filter jurnal" :count="$this->journals->total()" count-label="jurnal">
        <x-ui.form-field label="Nomor jurnal" for="journal-q">
            <input
                id="journal-q"
                type="search"
                wire:model.live.debounce.300ms="q"
                placeholder="Contoh: JV-2026-0001"
                class="w-full rounded-md border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:border-accent"
            />
        </x-ui.form-field>

        <x-ui.form-field label="Tanggal buku" for="journal-date">
            <input
                id="journal-date"
                type="date"
                wire:model.live="date"
                class="w-full rounded-md border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:border-accent"
            />
        </x-ui.form-field>

        <x-ui.form-field label="Cabang" for="journal-branch">
            <select
                id="journal-branch"
                wire:model.live="branch"
                class="w-full rounded-md border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:border-accent"
            >
                <option value="">Semua cabang</option>
                @foreach ($this->branches as $b)
                    <option value="{{ $b->id }}">{{ $b->code }} — {{ $b->name }}</option>
                @endforeach
            </select>
        </x-ui.form-field>

        <x-ui.form-field label="Akun COA" for="journal-account">
            <select
                id="journal-account"
                wire:model.live="account"
                class="w-full rounded-md border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:border-accent"
            >
                <option value="">Semua akun</option>
                @foreach ($this->accounts as $a)
                    <option value="{{ $a->id }}">{{ $a->code }} — {{ $a->name }}</option>
                @endforeach
            </select>
        </x-ui.form-field>

        <x-slot:reset>
            <x-ui.button type="button" variant="link" size="sm" wire:click="resetFilters">
                Reset filter
            </x-ui.button>
        </x-slot:reset>
    </x-ui.filter-bar>

    <div wire:loading.attr="aria-busy">
        <x-ui.data-table caption="Daftar jurnal umum per cabang beserta total debit, kredit, dan status">
            <x-slot:head>
                <tr>
                    <th scope="col" class="px-4 py-3">Jurnal</th>
                    <th scope="col" class="px-4 py-3">Tanggal</th>
                    <th scope="col" class="px-4 py-3">Cabang</th>
                    <th scope="col" class="px-4 py-3 text-right">Debit</th>
                    <th scope="col" class="px-4 py-3 text-right">Kredit</th>
                    <th scope="col" class="px-4 py-3">Status</th>
                    <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </x-slot:head>

            <tr wire:loading.delay wire:target="q,date,branch,account,resetFilters,gotoPage,previousPage,nextPage">
                <td colspan="7" class="px-4 py-5">
                    <x-ui.skeleton :lines="4" label="Memuat jurnal…" />
                </td>
            </tr>

            @forelse ($this->journals as $j)
                <tr wire:key="jh-{{ $j->id }}-{{ $j->transaction_date }}" wire:loading.remove wire:target="q,date,branch,account,resetFilters,gotoPage,previousPage,nextPage">
                    <td class="px-4 py-3">
                        <div class="font-mono text-xs text-ink">{{ $j->journal_number }}</div>
                        <div class="mt-0.5 max-w-md truncate text-xs text-ink-soft" title="{{ $j->description }}">{{ $j->description }}</div>
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-sm text-ink-soft">
                        <x-ui.date :value="$j->transaction_date" />
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-sm text-ink-soft">
                        <span class="font-mono text-xs">{{ $j->branch_code }}</span>
                        <span class="sr-only">{{ $j->branch_name }}</span>
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-right text-sm">
                        <x-ui.money :amount="$j->total_debit" tone="debit" />
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-right text-sm">
                        <x-ui.money :amount="$j->total_credit" tone="kredit" />
                    </td>
                    <td class="whitespace-nowrap px-4 py-3">
                        <x-ui.status-badge :status="$j->is_reversed ? 'REVERSED' : 'POSTED'" />
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-right">
                        @if ($this->canReverse && ! $j->is_reversed)
                            <x-ui.button
                                :href="route('accounting.journals.reverse', ['journal' => $j->id, 'date' => $j->transaction_date])"
                                variant="secondary"
                                size="sm"
                            >
                                Ajukan pembalik
                            </x-ui.button>
                        @else
                            <span class="text-xs text-ink-soft/60">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr wire:loading.remove wire:target="q,date,branch,account,resetFilters,gotoPage,previousPage,nextPage">
                    <td colspan="7" class="px-4 py-10 text-center text-sm text-ink-soft">
                        Tidak ada jurnal yang cocok dengan filter ini.
                    </td>
                </tr>
            @endforelse
        </x-ui.data-table>
    </div>

    <div>{{ $this->journals->links() }}</div>
</div>
