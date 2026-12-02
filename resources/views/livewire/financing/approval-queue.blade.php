<div class="space-y-6">
    <x-ui.page-header
        eyebrow="Pembiayaan"
        title="Antrian Persetujuan Pembiayaan"
        subtitle="Tinjau pengajuan yang menunggu persetujuan; setujui satu per satu atau sekaligus."
        :breadcrumbs="[['label' => 'Pembiayaan'], ['label' => 'Antrian Persetujuan']]"
    />

    @if (session()->has('financing-approval-status'))
        <div role="status" class="rounded-md border border-success/25 bg-success/10 px-4 py-3 text-sm text-success">
            {{ session('financing-approval-status') }}
        </div>
    @endif

    @error('bulk')
        <div role="alert" class="rounded-md border border-danger/25 bg-danger/10 px-4 py-3 text-sm text-danger">{{ $message }}</div>
    @enderror

    @if ($this->accounts->isEmpty())
        <x-ui.empty-state title="Tidak ada pengajuan menunggu" description="Semua pengajuan pembiayaan di cabang aktif sudah diproses." />
    @else
        <x-ui.data-table caption="Daftar pengajuan pembiayaan yang menunggu persetujuan">
            <x-slot:head>
                <tr>
                    <th scope="col" class="w-10 px-4 py-3">
                        <x-ui.checkbox wire:model.live="selectAllOnPage" aria-label="Pilih semua pengajuan di halaman ini" />
                    </th>
                    <th scope="col" class="px-4 py-3">Akun</th>
                    <th scope="col" class="px-4 py-3">Anggota</th>
                    <th scope="col" class="px-4 py-3">Akad</th>
                    <th scope="col" class="px-4 py-3 text-right">Pokok</th>
                    <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </x-slot:head>

            @foreach ($this->accounts as $a)
                <tr @class(['bulk-row-selected' => in_array($a->id, $this->selectedIdList, true)]) wire:key="fin-{{ $a->id }}">
                    <td class="px-4 py-3">
                        <x-ui.checkbox wire:model.live="selectedIds" value="{{ $a->id }}" aria-label="Pilih pengajuan {{ $a->account_number }}" />
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-ink">{{ $a->account_number }}</td>
                    <td class="px-4 py-3 text-sm text-ink">
                        {{ $a->member?->name ?? '-' }}
                        <span class="block text-xs text-ink-soft">{{ $a->member?->cif }}</span>
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-xs text-ink-soft">{{ $a->akad_type?->value }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-right text-sm tabular-nums text-ink">
                        Rp {{ number_format((float) $a->principal_amount, 2, ',', '.') }}
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-right text-sm">
                        @can('approve', $a)
                            <x-ui.confirm-button
                                action="approve({{ $a->id }})"
                                :title="'Setujui pengajuan '.$a->account_number.'?'"
                                :text="$a->member?->name.' — pokok Rp '.number_format((float) $a->principal_amount, 2, ',', '.').' akan disetujui.'"
                                confirm-text="Ya, setujui"
                                tone="success"
                                icon="question"
                            >Setujui</x-ui.confirm-button>
                        @else
                            <span class="text-xs text-ink-soft">Tidak berwenang</span>
                        @endcan
                    </td>
                </tr>
            @endforeach
        </x-ui.data-table>

        <x-ui.bulk-actions
            :count="$this->selectedCount"
            label="pengajuan pembiayaan"
            :has-status="false"
            :deletable="false"
        >
            <x-slot:extra>
                <x-ui.confirm-button
                    action="bulkApprove"
                    :title="'Setujui '.$this->selectedCount.' pengajuan pembiayaan?'"
                    text="Pengajuan yang tidak lolos policy (cabang, izin, maker-checker, atau limit approval) akan dilewati otomatis."
                    confirm-text="Ya, setujui terpilih"
                    tone="success"
                    icon="question"
                >Setujui terpilih</x-ui.confirm-button>
            </x-slot:extra>
        </x-ui.bulk-actions>
    @endif
</div>
