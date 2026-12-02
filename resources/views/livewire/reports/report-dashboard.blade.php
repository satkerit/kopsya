<div class="space-y-6">
    <x-ui.page-header
        eyebrow="Akuntansi"
        title="Laporan Keuangan SAK Syariah"
        subtitle="Laporan Posisi Keuangan (Neraca) dan Perhitungan Hasil Usaha."
        :breadcrumbs="[['label' => 'Akuntansi'], ['label' => 'Laporan Keuangan']]"
    >
        <x-slot:actions>
            <label class="inline-flex cursor-pointer items-center gap-2 rounded-md border border-hairline bg-surface px-3 py-2 text-sm text-ink">
                <input
                    type="checkbox"
                    wire:model.live="consolidated"
                    class="h-4 w-4 rounded-sm border-hairline text-accent focus:ring-accent"
                >
                <span>Konsolidasi semua cabang</span>
            </label>

            <x-ui.button type="button" variant="secondary" onclick="window.print()">
                Cetak
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <p class="text-xs text-ink-soft" aria-live="polite">
        Menampilkan:
        <span class="font-semibold text-ink">{{ $consolidated ? 'seluruh cabang (konsolidasi)' : 'cabang aktif saja' }}</span>
    </p>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Neraca --}}
        <x-ui.card title="Laporan Posisi Keuangan" subtitle="Neraca per hari buku">
            <dl class="space-y-3 text-sm">
                <div class="flex items-baseline justify-between gap-4">
                    <dt class="text-ink-soft">Total Aset</dt>
                    <dd class="tabular-nums text-ink">
                        <x-ui.money :amount="$this->balanceSheet['assets']" />
                    </dd>
                </div>
                <div class="flex items-baseline justify-between gap-4">
                    <dt class="text-ink-soft">Total Liabilitas</dt>
                    <dd class="tabular-nums text-ink">
                        <x-ui.money :amount="$this->balanceSheet['liabilities']" />
                    </dd>
                </div>
                <div class="flex items-baseline justify-between gap-4">
                    <dt class="text-ink-soft">Dana Syirkah Temporer (DST)</dt>
                    <dd class="tabular-nums text-ink">
                        <x-ui.money :amount="$this->balanceSheet['dst']" />
                    </dd>
                </div>

                <div class="flex items-baseline justify-between gap-4 border-t border-hairline pt-3">
                    <dt class="text-sm font-semibold text-ink">Total Ekuitas</dt>
                    <dd class="font-display text-2xl tabular-nums text-accent">
                        <x-ui.money :amount="$this->balanceSheet['equity']" />
                    </dd>
                </div>
            </dl>
        </x-ui.card>

        {{-- Laba Rugi --}}
        <x-ui.card title="Perhitungan Hasil Usaha" subtitle="Laba rugi koperasi">
            <dl class="space-y-3 text-sm">
                <div class="flex items-baseline justify-between gap-4">
                    <dt class="text-ink-soft">Pendapatan Operasional</dt>
                    <dd class="tabular-nums text-kredit">
                        <x-ui.money :amount="$this->income['revenue']" />
                    </dd>
                </div>
                <div class="flex items-baseline justify-between gap-4">
                    <dt class="text-ink-soft">Beban Operasional</dt>
                    <dd class="tabular-nums text-debit">
                        <x-ui.money :amount="$this->income['expense']" />
                    </dd>
                </div>

                <div class="flex items-baseline justify-between gap-4 border-t border-hairline pt-3">
                    <dt class="text-sm font-semibold text-ink">Sisa Hasil Usaha (SHU) Bersih</dt>
                    <dd class="font-display text-2xl tabular-nums text-accent">
                        <x-ui.money :amount="$this->income['net_income']" />
                    </dd>
                </div>
            </dl>
        </x-ui.card>
    </div>

    <p class="text-xs text-ink-soft">
        Denda keterlambatan (ta'zir) tidak termasuk dalam Perhitungan Hasil Usaha; seluruhnya dicatat pada Dana Kebajikan.
    </p>
</div>
