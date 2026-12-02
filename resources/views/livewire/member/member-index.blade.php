<div class="space-y-6">
    <x-ui.page-header
        eyebrow="Keanggotaan"
        title="Manajemen Anggota (CIF)"
        subtitle="Pendaftaran, persetujuan data (maker-checker), dan aktivasi keanggotaan."
        :breadcrumbs="[['label' => 'Anggota (CIF)']]"
    >
        <x-slot:actions>
            @can('create', \App\Domain\Member\Models\Member::class)
                <x-ui.button type="button" wire:click="$dispatch('open-member-form')">
                    Tambah Anggota
                </x-ui.button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    @if (session()->has('member-status'))
        <div role="status" class="rounded-md border border-success/25 bg-success/10 px-4 py-3 text-sm text-success">
            {{ session('member-status') }}
        </div>
    @endif

    @error('activation')
        <div role="alert" class="rounded-md border border-danger/25 bg-danger/10 px-4 py-3 text-sm text-danger">{{ $message }}</div>
    @enderror
    @error('approval')
        <div role="alert" class="rounded-md border border-danger/25 bg-danger/10 px-4 py-3 text-sm text-danger">{{ $message }}</div>
    @enderror
    @error('deletion')
        <div role="alert" class="rounded-md border border-danger/25 bg-danger/10 px-4 py-3 text-sm text-danger">{{ $message }}</div>
    @enderror
    @error('rejectionReason')
        <div role="alert" class="rounded-md border border-danger/25 bg-danger/10 px-4 py-3 text-sm text-danger">{{ $message }}</div>
    @enderror

    <x-ui.filter-bar label="Filter anggota" :count="$this->members->total()">
        <x-ui.form-field label="Cari anggota" for="member-search" helper="Cocokkan CIF atau nama.">
            <input id="member-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Contoh: 00100001 atau nama" class="w-full rounded-md border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:border-accent" />
        </x-ui.form-field>

        <x-ui.form-field label="Status keanggotaan" for="member-status">
            <select id="member-status" wire:model.live="statusFilter" class="w-full rounded-md border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:border-accent">
                <option value="">Semua status</option>
                @foreach ($statuses as $st)
                    <option value="{{ $st->value }}">{{ \App\Support\Labels::status($st->value) }}</option>
                @endforeach
            </select>
        </x-ui.form-field>

        <x-ui.form-field label="Status approval" for="member-approval">
            <select id="member-approval" wire:model.live="approvalFilter" class="w-full rounded-md border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:border-accent">
                <option value="">Semua approval</option>
                @foreach ($approvalStatuses as $st)
                    <option value="{{ $st->value }}">{{ $st->value }}</option>
                @endforeach
            </select>
        </x-ui.form-field>
    </x-ui.filter-bar>

    @if ($this->members->isEmpty())
        <x-ui.empty-state title="Tidak ada anggota yang cocok" description="Ubah kata kunci/filter, atau tambahkan anggota baru." />
    @else
        <div wire:loading.attr="aria-busy" wire:target="search,statusFilter,approvalFilter,gotoPage,previousPage,nextPage">
        <x-ui.data-table caption="Daftar anggota koperasi beserta status keanggotaan dan approval">
            <x-slot:head>
                <tr>
                    <th scope="col" class="w-10 px-4 py-3">
                        <x-ui.checkbox wire:model.live="selectAllOnPage" aria-label="Pilih semua anggota di halaman ini" />
                    </th>
                    <th scope="col" class="px-4 py-3">CIF</th>
                    <th scope="col" class="px-4 py-3">Nama</th>
                    <th scope="col" class="px-4 py-3">Tipe</th>
                    <th scope="col" class="px-4 py-3">Cabang</th>
                    <th scope="col" class="px-4 py-3">Status</th>
                    <th scope="col" class="px-4 py-3">Approval</th>
                    <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </x-slot:head>

            <tr wire:loading.delay wire:target="search,statusFilter,approvalFilter,gotoPage,previousPage,nextPage">
                <td colspan="8" class="px-4 py-5"><x-ui.skeleton :lines="4" label="Memuat anggota…" /></td>
            </tr>

            @foreach ($this->members as $member)
                <tr @class(['bulk-row-selected' => in_array($member->id, $this->selectedIdList, true)]) wire:key="member-{{ $member->id }}" wire:loading.remove wire:target="search,statusFilter,approvalFilter,gotoPage,previousPage,nextPage">
                    <td class="px-4 py-3">
                        <x-ui.checkbox wire:model.live="selectedIds" value="{{ $member->id }}" aria-label="Pilih anggota {{ $member->cif }}" />
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 font-mono text-xs tabular-nums text-ink">{{ $member->cif }}</td>
                    <td class="px-4 py-3 text-sm font-medium text-ink">{{ $member->name }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-xs text-ink-soft">{{ $member->member_type?->value }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-sm text-ink-soft">{{ $member->branch?->code }} — {{ $member->branch?->name }}</td>
                    <td class="whitespace-nowrap px-4 py-3"><x-ui.status-badge :status="$member->status->value" /></td>
                    <td class="whitespace-nowrap px-4 py-3 text-xs">
                        <span class="rounded-full bg-slate-100 px-2 py-1 text-slate-700">{{ $member->approval_status?->value }}</span>
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-right text-sm">
                        <span class="inline-flex items-center gap-3">
                            @can('approve', $member)
                                <x-ui.confirm-button
                                    action="approve({{ $member->id }})"
                                    :title="'Setujui data anggota?'"
                                    :text="$member->name.' ('.$member->cif.') akan ditandai disetujui.'"
                                    confirm-text="Ya, setujui"
                                    tone="success"
                                    icon="question"
                                >Setujui</x-ui.confirm-button>
                                <button
                                    type="button"
                                    x-data
                                    x-on:click="window.kopsyaPrompt({
                                        title: 'Tolak pengajuan anggota?',
                                        text: @js($member->name.' ('.$member->cif.')'),
                                        inputLabel: 'Alasan penolakan',
                                        inputPlaceholder: 'Contoh: dokumen KTP tidak terbaca',
                                        confirmText: 'Ya, tolak pengajuan',
                                    }).then((reason) => { if (reason) { $wire.rejectWithReason({{ $member->id }}, reason) } })"
                                    class="rounded-md px-2.5 py-1.5 text-xs font-semibold text-danger transition-colors hover:bg-danger/10"
                                >Tolak</button>
                            @endcan
                            @can('update', $member)
                                <x-ui.button type="button" variant="link" size="sm" wire:click="$dispatch('open-member-form', { memberId: {{ $member->id }} })">Ubah</x-ui.button>
                            @endcan
                            @can('activate', $member)
                                <x-ui.confirm-button
                                    action="activate({{ $member->id }})"
                                    title="Aktifkan anggota?"
                                    :text="$member->name.' akan diaktifkan dan simpanan pokok/wajib dibukukan sesuai parameter cabang.'"
                                    confirm-text="Ya, aktifkan"
                                    tone="success"
                                    icon="question"
                                >Aktifkan</x-ui.confirm-button>
                            @endcan
                            @can('delete', $member)
                                <x-ui.confirm-button
                                    action="delete({{ $member->id }})"
                                    :title="'Hapus data anggota?'"
                                    :text="$member->name.' ('.$member->cif.') akan dihapus permanen. Data anggota yang sudah bertransaksi akan menolak penghapusan.'"
                                    confirm-text="Ya, hapus anggota"
                                    variant="danger"
                                >Hapus</x-ui.confirm-button>
                            @endcan
                        </span>
                    </td>
                </tr>
            @endforeach
        </x-ui.data-table>

        <div>{{ $this->members->links() }}</div>
        </div>

        <x-ui.bulk-actions
            :count="$this->selectedCount"
            label="anggota"
            :has-status="$this->hasBulkStatus"
        />
    @endif

    <livewire:member.member-form />
</div>