<div class="space-y-6">
    <x-ui.page-header
        eyebrow="Akuntansi"
        title="Manajemen Akun COA"
        subtitle="Tabel lengkapan 7-digit Chart of Accounts sesuai PSAK dan Permenkop UKM"
        :breadcrumbs="[['label' => 'Akuntansi'], ['label' => 'Manajemen Akun COA']]"
    />

    <x-ui.filter-bar label="Filter dan pencarian akun COA">
        <x-ui.form-field label="Cari" for="coa-q">
            <input
                type="text"
                id="coa-q"
                wire:model.debounce.300q
                class="w-full rounded-md border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:border-accent"
                placeholder="Kode atau nama akun..."
            >
        </x-ui.form-field>

        <x-ui.form-field label="Kategori" for="coa-category">
            <select
                id="coa-category"
                wire:model="category"
                class="w-full rounded-md border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:border-accent"
            >
                <option value="">Semua kategori</option>
                @foreach ($coaCategories as $c)
                    <option value="{{ $c->value }}" @selected((string) $category === (string) $c->value)>
                        {{ $c->label ?? $c->value }}
                    </option>
                @endforeach
            </select>
        </x-ui.form-field>

        <x-ui.form-field label="Saldo normal" for="coa-bal">
            <select
                id="coa-bal"
                wire:model="bal"
                class="w-full rounded-md border border-hairline bg-surface px-3 py-2 text-sm text-ink focus-border-accent"
            >
                <option value="">Semua saldo normal</option>
                @foreach ($normalBalances as $n)
                    <option value="{{ $n->value }}" @selected((string) $bal === (string) $n->value)>
                        {{ $n->label ?? $n->value }}
                    </option>
                @endforeach
            </select>
        </x-ui.form-field>

        <x-slot:reset>
            <x-ui.button type="button" variant="link" size="sm" wire:click="resetFilters">
                Reset filter
            </x-ui.button>
        </x-slot:reset>
    </x-ui.filter-bar>

    <x-ui.data-table caption="Daftar Akun COA ({{ $accounts->total() }} rekord)">
        <x-slot:head>
            <tr>
                <th scope="col" class="px-4 py-3">Kode</th>
                <th scope="col" class="px-4 py-3">Nama</th>
                <th scope="col" class="px-4 py-3">Kategori</th>
                <th scope="col" class="px-4 py-3">Saldo Normal</th>
                <th scope="col" class="px-4 py-3 text-center">Header</th>
                <th scope="col" class="px-4 py-3 text-center">RAK</th>
                <th scope="col" class="px-4 py-3 text-right">Aksi</th>
            </tr>
        </x-slot:head>

        @forelse ($accounts as $account)
            <tr wire:key="coa-{{ $account->id }}" wire:loading.remove wire:target="q,category,bal,resetFilters,gotoPage,previousPage,nextPage">
                <td class="whitespace-nowrap px-4 py-3 font-mono text-sm text-ink">{{ $account->code }}</td>
                <td class="px-4 py-3 text-sm text-ink">{{ $account->name }}</td>
                <td class="px-4 py-3 text-sm text-ink-soft">
                    <span class="font-mono text-xs uppercase">{{ $account->category }}</span>
                </td>
                <td class="px-4 py-3 text-sm text-ink-soft">
                    <span class="font-mono text-xs uppercase">{{ $account->normal_balance }}</span>
                </td>
                <td class="px-4 py-3 text-center text-sm text-ink-soft">
                    @if ($account->is_header)
                        <span class="badge badge-soft">Ya</span>
                    @else
                        <span class="text-ink-soft">Tidak</span>
                    @endif
                </td>
                <td class="px-4 py-3 text-center text-sm text-ink-soft">
                    @if ($account->is_rak)
                        <span class="badge badge-accent">Ya</span>
                    @else
                        <span class="text-ink-soft">Tidak</span>
                    @endif
                </td>
                <td class="px-4 py-3 text-right text-sm">
                    <x-ui.button
                        type="button"
                        variant="link"
                        size="sm"
                        wire:click="open({{ $account->id }})"
                    >
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                            <line x1="11" y1="5" x2="11" y2="19"></line>
                            <line x1="18" y1="5" x2="18" y2="10"></line>
                        </svg>
                    </x-ui.button>
                    <x-ui.button
                        type="button"
                        variant="danger"
                        size="sm"
                        wire:click="delete({{ $account->id }})"
                        wire:confirm="Yakin menghapus akun COA {{ $account->code }} — {{ $account->name }}? Tindakan ini tidak dapat dibatalkan jika sudah ada transaksi terkait."
                    >
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 6h18"></path>
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"></path>
                            <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                            <line x1="10" y1="11" x2="10" y2="17"></line>
                            <line x1="14" y1="11" x2="14" y2="17"></line>
                        </svg>
                    </x-ui.button>
                </td>
            </tr>
        @empty
            <tr wire:loading.remove wire:target="q,category,bal,resetFilters,gotoPage,previousPage,nextPage">
                <td colspan="7" class="px-4 py-10 text-center text-sm text-ink-soft">
                    Tidak ada akun COA sesuai filter yang diterapkan.
                </td>
            </tr>
        @endforelse
    </x-ui.data-table>

    <div>{{ $accounts->links() }}</div>

    <!-- Maker-Checker Queue Modal -->
    @if ($canApprove || $canRequest)
        <x-ui.modal title="Antrian Pengajuan Perubahan" closeEvent="close" maxWidth="max-w-lg">
            @if ($canApprove)
                <p class="text-ink-soft mb-4">Menunggu persetujuan {{ $pendingRequests->count() }} pengajuan.</p>

                <x-ui.data-table>
                    <x-slot:head>
                        <tr>
                            <th scope="col" class="px-4 py-3">#</th>
                            <th scope="col" class="px-4 py-3">Kode Parameter</th>
                            <th scope="col" class="px-4 py-3">Label</th>
                            <th scope="col" class="px-4 py-3">Nilai Saat Ini</th>
                            <th scope="col" class="px-4 py-3">Diajukan Oleh</th>
                            <th scope="col" class="px-4 py-3">Tanggal</th>
                            <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </x-slot:head>

                    @foreach ($pendingRequests as $req)
                        <tr wire:key="req-{{ $req->id }}">
                            <td class="px-4 py-3 text-xs text-ink-soft">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-ink">{{ $req->parameter?->param_key ?? '' }}</td>
                            <td class="px-4 py-3 text-xs text-ink">{{ $req->parameter?->label ?? '' }}</td>
                            <td class="px-4 py-3 text-xs text-ink">{{ $req->parameter?->current_value ?? '' }}</td>
                            <td class="px-4 py-3 text-xs text-ink-soft">{{ $req->requestedBy?->name ?? 'Tidak diketahui' }}</td>
                            <td class="px-4 py-3 text-xs text-ink-soft">{{ $req->requested_at ? carbon($req->requested_at)->format('d M Y H:i') : '' }}</td>
                            <td class="px-4 py-3 text-right text-xs">
                                <x-ui.button
                                    type="button"
                                    variant="link"
                                    size="xs"
                                    wire:click="confirmApprove({{ $req->id }})"
                                >
                                    Terima
                                </x-ui.button>
                                <x-ui.button
                                    type="button"
                                    variant="danger"
                                    size="xs"
                                    wire:click="startReject({{ $req->id }})"
                                >
                                    Tolak
                                </x-ui.button>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.data-table>
            @endif

            @if ($canRequest)
                <p class="text-ink-soft mb-4">Anda memiliki {{ $pendingRequests->count() }} pengajuan menunggu persetujuan.</p>
            @endif

            <x-slot:footer>
                @if ($canApprove)
                    <x-ui.button type="button" variant="secondary" size="sm" wire:click="close">Tutup</x-ui.button>
                @endif
            </x-slot:footer>
        </x-ui.modal>
    @endif
</div>