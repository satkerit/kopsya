<div class="space-y-6">
    <x-ui.page-header
        eyebrow="Simpanan"
        title="Rekening Simpanan"
        subtitle="Pembukaan rekening simpanan reguler dan simpanan berjangka/deposito (bilyet)."
        :breadcrumbs="[['label' => 'Rekening Simpanan']]"
    >
        <x-slot:actions>
            <x-ui.button type="button" wire:click="$dispatch('open-saving-account-form')">Buka Rekening</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if (session()->has('saving-account-status'))
        <div role="status" class="rounded-md border border-success/25 bg-success/10 px-4 py-3 text-sm text-success">{{ session('saving-account-status') }}</div>
    @endif
    @error('approval')
        <div role="alert" class="rounded-md border border-danger/25 bg-danger/10 px-4 py-3 text-sm text-danger">{{ $message }}</div>
    @enderror
    @error('bulk')
        <div role="alert" class="rounded-md border border-danger/25 bg-danger/10 px-4 py-3 text-sm text-danger">{{ $message }}</div>
    @enderror

    <x-ui.filter-bar label="Filter rekening" :count="$this->accounts->total()">
        <x-ui.form-field label="Cari" for="sa-search" helper="No rekening, bilyet, CIF, atau nama.">
            <input id="sa-search" type="search" wire:model.live.debounce.300ms="search" class="w-full rounded-md border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:border-accent" />
        </x-ui.form-field>
        <x-ui.form-field label="Jenis" for="sa-type">
            <select id="sa-type" wire:model.live="typeFilter" class="w-full rounded-md border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:border-accent">
                <option value="">Semua</option>
                <option value="REGULAR">Reguler</option>
                <option value="DEPOSITO">Deposito/Berjangka</option>
            </select>
        </x-ui.form-field>
    </x-ui.filter-bar>

    @if ($this->accounts->isEmpty())
        <x-ui.empty-state title="Belum ada rekening simpanan" description="Buka rekening simpanan reguler atau deposito untuk anggota." />
    @else
        <x-ui.data-table caption="Daftar rekening simpanan">
            <x-slot:head>
                <tr>
                    <th scope="col" class="w-10 px-4 py-3">
                        <x-ui.checkbox wire:model.live="selectAllOnPage" aria-label="Pilih semua rekening di halaman ini" />
                    </th>
                    <th class="px-4 py-3">No. Rekening</th>
                    <th class="px-4 py-3">Anggota</th>
                    <th class="px-4 py-3">Produk</th>
                    <th class="px-4 py-3">Jenis</th>
                    <th class="px-4 py-3">Saldo</th>
                    <th class="px-4 py-3">Bilyet/Jatuh Tempo</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Approval</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </x-slot:head>
            @foreach ($this->accounts as $account)
                <tr @class(['bulk-row-selected' => in_array($account->id, $this->selectedIdList, true)]) wire:key="sa-{{ $account->id }}">
                    <td class="px-4 py-3">
                        <x-ui.checkbox wire:model.live="selectedIds" value="{{ $account->id }}" aria-label="Pilih rekening {{ $account->account_number }}" />
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-ink">{{ $account->account_number }}</td>
                    <td class="px-4 py-3 text-sm text-ink">{{ $account->member?->name }} <span class="block text-xs text-ink-soft">{{ $account->member?->cif }}</span></td>
                    <td class="px-4 py-3 text-sm text-ink-soft">{{ $account->product?->name }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-xs text-ink-soft">{{ $account->term_months ? 'DEPOSITO '.$account->term_months.' bln' : 'REGULER' }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-sm tabular-nums text-ink">Rp {{ number_format((float) $account->balance, 2, ',', '.') }}</td>
                    <td class="px-4 py-3 text-xs text-ink-soft">
                        @if ($account->bilyet_number)
                            <a href="{{ route('saving-accounts.bilyet', $account) }}" class="font-mono text-accent hover:underline">{{ $account->bilyet_number }}</a>
                            <span class="block">JT: {{ $account->maturity_date?->format('d/m/Y') }}</span>
                        @else
                            -
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-xs text-ink-soft">{{ $account->status->value }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-xs text-ink-soft">{{ $account->approval_status ?? 'APPROVED' }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-right text-sm">
                        @if (($account->approval_status ?? 'APPROVED') === 'PENDING_APPROVAL')
                            <span class="inline-flex items-center gap-2">
                                <x-ui.confirm-button
                                    action="approve({{ $account->id }})"
                                    title="Setujui pembukaan rekening?"
                                    :text="'Rekening '.$account->account_number.' akan disetujui dan siap bertransaksi.'"
                                    confirm-text="Ya, setujui"
                                    tone="success"
                                    icon="question"
                                >Setujui</x-ui.confirm-button>
                                <button
                                    type="button"
                                    x-data
                                    x-on:click="window.kopsyaPrompt({
                                        title: 'Tolak pembukaan rekening?',
                                        text: @js('Rekening '.$account->account_number),
                                        inputLabel: 'Alasan penolakan',
                                        inputPlaceholder: 'Contoh: dokumen pendukung belum lengkap',
                                        confirmText: 'Ya, tolak pengajuan',
                                    }).then((reason) => { if (reason) { $wire.rejectWithReason({{ $account->id }}, reason) } })"
                                    class="rounded-md px-2.5 py-1.5 text-xs font-semibold text-danger transition-colors hover:bg-danger/10"
                                >Tolak</button>
                            </span>
                        @else
                            <span class="text-xs text-slate-400">-</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.data-table>
        <div>{{ $this->accounts->links() }}</div>

        <x-ui.bulk-actions
            :count="$this->selectedCount"
            label="pengajuan rekening"
            :has-status="false"
        >
            <x-slot:extra>
                <x-ui.confirm-button
                    action="bulkApprove"
                    :title="'Setujui '.$this->selectedCount.' pengajuan rekening?'"
                    text="Hanya pengajuan PENDING yang akan disetujui; baris lain dilewati otomatis. Maker tidak boleh menyetujui pengajuannya sendiri."
                    confirm-text="Ya, setujui terpilih"
                    tone="success"
                    icon="question"
                >Setujui terpilih</x-ui.confirm-button>

                <button
                    type="button"
                    x-data
                    x-on:click="window.kopsyaPrompt({
                        title: 'Tolak pengajuan rekening terpilih?',
                        text: @js($this->selectedCount.' pengajuan akan ditolak dengan alasan yang sama.'),
                        inputLabel: 'Alasan penolakan',
                        inputPlaceholder: 'Contoh: dokumen pendukung belum lengkap',
                        confirmText: 'Ya, tolak terpilih',
                    }).then((reason) => { if (reason) { $wire.bulkRejectWithReason(reason) } })"
                    class="rounded-md border border-danger/30 bg-danger/5 px-2.5 py-1.5 text-xs font-semibold text-danger transition-colors hover:bg-danger/10"
                >Tolak terpilih</button>
            </x-slot:extra>
        </x-ui.bulk-actions>
    @endif

    <livewire:saving.account-form />
</div>