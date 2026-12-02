<div class="space-y-6">
    <x-ui.page-header
        eyebrow="Operasional"
        title="Teller"
        subtitle="Setoran dan penarikan simpanan, termasuk transaksi lintas cabang."
        :breadcrumbs="[['label' => 'Operasional'], ['label' => 'Teller']]"
    />

    {{-- Pencarian rekening --}}
    <x-ui.card title="Cari Rekening" subtitle="Cari berdasarkan nomor rekening, CIF, atau nama anggota.">
        <livewire:teller.account-search />
    </x-ui.card>

    <div class="grid gap-6 xl:grid-cols-12">
        {{-- Ringkasan rekening --}}
        <section class="xl:col-span-4" aria-labelledby="teller-ringkasan">
            <div class="overflow-hidden rounded-lg border border-hairline bg-surface shadow-sm xl:sticky xl:top-20">
                <div class="border-b border-hairline px-5 py-4">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-ink-soft">Rekening Terpilih</p>
                    <h2 id="teller-ringkasan" class="mt-1 text-sm font-semibold text-ink">Ringkasan Rekening</h2>
                </div>

                @if ($this->account)
                    <div class="space-y-5 px-5 py-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-ink">{{ $this->account->member->name }}</p>
                                <p class="mt-0.5 font-mono text-xs text-ink-soft">{{ $this->account->member->cif }}</p>
                            </div>
                            <x-ui.status-badge :status="$this->account->status->value ?? $this->account->status" />
                        </div>

                        <dl class="grid gap-3 text-sm sm:grid-cols-2 xl:grid-cols-1">
                            <div class="rounded-md bg-ivory/50 px-3 py-2.5">
                                <dt class="text-[11px] font-medium uppercase tracking-[0.08em] text-ink-soft">No. Rekening</dt>
                                <dd class="mt-1 font-mono text-xs text-ink">{{ $this->account->account_number }}</dd>
                            </div>
                            <div class="rounded-md bg-ivory/50 px-3 py-2.5">
                                <dt class="text-[11px] font-medium uppercase tracking-[0.08em] text-ink-soft">Produk</dt>
                                <dd class="mt-1 text-sm text-ink">{{ $this->account->product->name }}</dd>
                            </div>
                            <div class="rounded-md bg-ivory/50 px-3 py-2.5 sm:col-span-2 xl:col-span-1">
                                <dt class="text-[11px] font-medium uppercase tracking-[0.08em] text-ink-soft">Cabang Pemilik</dt>
                                <dd class="mt-1 text-sm text-ink">
                                    <span class="font-mono text-xs">{{ $this->account->branch->code }}</span>
                                    <span class="text-ink-soft">— {{ $this->account->branch->name }}</span>
                                </dd>
                            </div>
                        </dl>

                        <div class="rounded-md border border-hairline bg-forest/[0.03] px-4 py-4">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-ink-soft">Saldo Saat Ini</p>
                            <p class="mt-1 text-2xl font-semibold tabular-nums text-ink">
                                <x-ui.money :amount="$this->account->balance" />
                            </p>
                        </div>

                        @if ($this->canViewPassbook)
                            <div class="flex flex-wrap gap-2 border-t border-hairline pt-4">
                                <a
                                    href="{{ route('teller.passbook', $this->account) }}"
                                    class="inline-flex items-center rounded-md border border-hairline bg-surface px-3 py-1.5 text-xs font-medium text-ink hover:bg-ivory"
                                >
                                    Lihat Passbook
                                </a>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="px-5 py-10 text-center">
                        <div class="mx-auto mb-3 grid h-10 w-10 place-items-center rounded-full bg-ivory text-ink-soft">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z"/></svg>
                        </div>
                        <p class="text-sm font-medium text-ink">Belum ada rekening dipilih</p>
                        <p class="mt-1 text-xs text-ink-soft">Pilih rekening dari hasil pencarian di atas untuk memulai transaksi.</p>
                    </div>
                @endif
            </div>
        </section>

        {{-- Form transaksi --}}
        <section class="xl:col-span-8" aria-labelledby="teller-transaksi">
            <x-ui.card title="Transaksi" subtitle="Isi detail transaksi setelah rekening dipilih.">
                <x-slot:actions>
                    @if ($this->account)
                        <span class="rounded-full bg-accent-soft px-2.5 py-1 text-[11px] font-medium text-accent">
                            {{ $this->account->account_number }}
                        </span>
                    @endif
                </x-slot:actions>

                @if ($statusMessage)
                    <div role="status" class="mb-5 flex flex-wrap items-center justify-between gap-2 rounded-md border border-success/25 bg-success/10 px-4 py-3 text-sm text-success">
                        <span>{{ $statusMessage }}</span>
                        @if ($lastTransactionId && $this->canPrintSlip)
                            <a
                                href="{{ route('teller.slip', ['transaction' => $lastTransactionId]) }}"
                                class="inline-flex items-center rounded-md border border-success/30 bg-white/60 px-2.5 py-1 text-xs font-semibold text-success hover:bg-white"
                            >
                                Cetak Bukti
                            </a>
                        @endif
                    </div>
                @endif

                @if ($errorMessage)
                    <div role="alert" class="mb-5 rounded-md border border-danger/25 bg-danger/10 px-4 py-3 text-sm text-danger">
                        {{ $errorMessage }}
                    </div>
                @endif

                @unless ($this->canTransact)
                    <div role="status" class="rounded-md border border-hairline bg-ivory/60 px-4 py-3 text-sm text-ink-soft">
                        Anda tidak memiliki izin transaksi teller
                        (<span class="font-mono text-xs">teller.transaction.create</span>).
                        Hubungi administrator untuk mendapatkan akses.
                    </div>
                @else
                <form wire:submit="prepareSubmit" class="space-y-5">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.form-field label="Jenis Transaksi" for="teller-type" required>
                            <select
                                id="teller-type"
                                wire:model="type"
                                aria-required="true"
                                @disabled(! $accountId)
                                class="w-full rounded-md border border-hairline bg-surface px-3 py-2.5 text-sm text-ink focus:border-accent focus:ring-1 focus:ring-accent/30 disabled:cursor-not-allowed disabled:bg-ivory disabled:text-ink-soft"
                            >
                                <option value="DEPOSIT">Setoran</option>
                                <option value="WITHDRAWAL">Penarikan</option>
                                <option value="SETOR_AWAL">Setoran Awal</option>
                                <option value="SETOR_AKHIR">Setoran Akhir</option>
                            </select>
                        </x-ui.form-field>

                        <x-ui.form-field
                            label="Nominal"
                            for="teller-amount"
                            :error="$errors->first('amount')"
                            helper="Rupiah, dua desimal. Contoh: 250000.00"
                            required
                        >
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-xs font-medium text-ink-soft">Rp</span>
                                <input
                                    id="teller-amount"
                                    type="text"
                                    inputmode="decimal"
                                    wire:model="amount"
                                    placeholder="0.00"
                                    aria-required="true"
                                    aria-invalid="{{ $errors->has('amount') ? 'true' : 'false' }}"
                                    @if ($errors->has('amount')) aria-describedby="teller-amount-error" @endif
                                    @disabled(! $accountId)
                                    class="w-full rounded-md border border-hairline bg-surface py-2.5 pl-10 pr-3 text-sm tabular-nums text-ink placeholder:text-ink-soft/50 focus:border-accent focus:ring-1 focus:ring-accent/30 disabled:cursor-not-allowed disabled:bg-ivory disabled:text-ink-soft"
                                />
                            </div>
                            <!-- Denomination breakdown -->
                            @if ($type === 'DEPOSIT' || $type === 'SETOR_AWAL')
                            <x-ui.form-field label="Denom" for="teller-denom" helper="Pilih pecahan uang (opsional)">
                                <select
                                    id="teller-denom"
                                    wire:model="denom"
                                    class="w-full rounded-md border border-hairline bg-surface px-3 py-2.5 text-sm text-ink focus:border-accent focus:ring-1 focus:ring-accent/30 disabled:cursor-not-allowed disabled:bg-ivory disabled:text-ink-soft"
                                >
                                    <option value="">— Pilih denom —</option>
                                    <option value="1000">1.000</option>
                                    <option value="2000">2.000</option>
                                    <option value="5000">5.000</option>
                                    <option value="10000">10.000</option>
                                    <option value="20000">20.000</option>
                                    <option value="50000">50.000</option>
                                    <option value="100000">100.000</option>
                                </select>
                            </x-ui.form-field>
                            @endif
                        </x-ui.form-field>
                    </div>

                    <x-ui.form-field
                        label="Keterangan"
                        for="teller-description"
                        :error="$errors->first('description')"
                        helper="Keterangan akan tercatat pada buku besar dan slip bukti transaksi."
                        required
                    >
                        <input
                            id="teller-description"
                            type="text"
                            wire:model="description"
                            placeholder="Contoh: Setoran tunai bulanan"
                            aria-required="true"
                            aria-invalid="{{ $errors->has('description') ? 'true' : 'false' }}"
                            @if ($errors->has('description')) aria-describedby="teller-description-error" @endif
                            @disabled(! $accountId)
                            class="w-full rounded-md border border-hairline bg-surface px-3 py-2.5 text-sm text-ink placeholder:text-ink-soft/50 focus:border-accent focus:ring-1 focus:ring-accent/30 disabled:cursor-not-allowed disabled:bg-ivory disabled:text-ink-soft"
                        />
                    </x-ui.form-field>

                    <div class="flex flex-col-reverse gap-3 border-t border-hairline pt-5 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-xs text-ink-soft">
                            @if ($accountId)
                                Periksa kembali data sebelum memproses transaksi.
                            @else
                                Pilih rekening terlebih dahulu untuk mengaktifkan form.
                            @endif
                        </p>
                        <x-ui.button type="submit" :disabled="! $accountId" wire:loading.attr="disabled" wire:target="prepareSubmit">
                            <span wire:loading.remove wire:target="prepareSubmit">Tinjau Transaksi</span>
                            <span wire:loading wire:target="prepareSubmit">Memvalidasi...</span>
                        </x-ui.button>
                    </div>
                </form>
                @endunless
            </x-ui.card>

            @if ($confirming && $this->account)
                <x-ui.modal
                    title="Konfirmasi Transaksi"
                    description="Periksa detail berikut. Transaksi akan membentuk jurnal otomatis setelah dikonfirmasi."
                    closeEvent="cancelSubmit"
                    maxWidth="max-w-lg"
                >
                    <dl class="divide-y divide-hairline text-sm">
                        <div class="flex items-baseline justify-between gap-4 py-3">
                            <dt class="text-ink-soft">Anggota</dt>
                            <dd class="text-right text-ink">
                                {{ $this->account->member->name }}
                                <span class="block font-mono text-xs text-ink-soft">{{ $this->account->member->cif }}</span>
                            </dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-4 py-3">
                            <dt class="text-ink-soft">Rekening</dt>
                            <dd class="text-right font-mono text-xs text-ink">{{ $this->account->account_number }}</dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-4 py-3">
                            <dt class="text-ink-soft">Jenis</dt>
                            <dd class="text-right"><x-ui.status-badge :status="$type" /></dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-4 py-3">
                            <dt class="text-ink-soft">Nominal</dt>
                            <dd class="text-right text-base font-semibold tabular-nums text-ink">
                                <x-ui.money :amount="$amount" />
                            </dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-4 py-3">
                            <dt class="text-ink-soft">Keterangan</dt>
                            <dd class="max-w-[60%] text-right text-ink break-words">{{ $description }}</dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-4 py-3">
                            <dt class="text-ink-soft">Saldo Saat Ini</dt>
                            <dd class="text-right tabular-nums text-ink"><x-ui.money :amount="$this->account->balance" /></dd>
                        </div>
                    </dl>

                    <x-slot:footer>
                        <x-ui.button type="button" variant="secondary" size="sm" wire:click="cancelSubmit">
                            Batal
                        </x-ui.button>
                        <x-ui.button type="button" size="sm" wire:click="confirmSubmit" wire:loading.attr="disabled" wire:target="confirmSubmit">
                            <span wire:loading.remove wire:target="confirmSubmit">Konfirmasi &amp; Proses</span>
                            <span wire:loading wire:target="confirmSubmit">Memproses...</span>
                        </x-ui.button>
                    </x-slot:footer>
                </x-ui.modal>
            @endif
        </section>
    </div>
</div>
