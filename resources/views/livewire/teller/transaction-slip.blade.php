@php
    $t = $this->trx;
    $appName = config('app.name', 'Kopsya');
    $monogram = collect(preg_split('/\s+/', trim($appName)))
        ->filter()
        ->take(2)
        ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('') ?: 'K';
@endphp

<div class="mx-auto max-w-lg space-y-4">
    <x-ui.page-header
        class="print:hidden"
        eyebrow="Teller"
        title="Bukti Transaksi"
        subtitle="Dokumen resmi untuk anggota."
        :breadcrumbs="[['label' => 'Teller', 'url' => route('teller.index')], ['label' => 'Bukti Transaksi']]"
    />

    @if (! $t)
        <x-ui.empty-state
            title="Transaksi tidak ditemukan"
            description="Periksa kembali nomor transaksi atau tanggal yang diminta."
        />
    @else
        <article class="overflow-hidden rounded-lg border border-hairline bg-surface shadow-sm print:rounded-none print:border-0 print:bg-white print:text-black print:shadow-none">
            <header class="flex items-center gap-3 px-6 py-5">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full border border-gold/60 bg-forest font-display text-base text-ivory" aria-hidden="true">
                    {{ $monogram }}
                </span>
                <div class="min-w-0">
                    <p class="font-display text-lg leading-tight text-ink">{{ $appName }}</p>
                    <p class="text-[11px] uppercase tracking-[0.14em] text-ink-soft">Koperasi Syariah</p>
                </div>
                <p class="ml-auto text-right text-[11px] font-semibold uppercase tracking-[0.14em] text-ink-soft">
                    Bukti Transaksi
                </p>
            </header>

            <div class="border-y-2 border-double border-hairline px-6 py-2">
                <p class="text-center font-mono text-[11px] text-ink-soft">
                    No. {{ str_pad((string) $t->id, 8, '0', STR_PAD_LEFT) }}
                </p>
            </div>

            <dl class="divide-y divide-hairline px-6 text-sm">
                <div class="flex items-baseline justify-between gap-4 py-2.5">
                    <dt class="text-ink-soft">Tanggal</dt>
                    <dd class="text-right text-ink"><x-ui.date :value="$t->trx_date" /></dd>
                </div>
                <div class="flex items-baseline justify-between gap-4 py-2.5">
                    <dt class="text-ink-soft">Rekening</dt>
                    <dd class="text-right font-mono text-xs text-ink">{{ $t->account_number }}</dd>
                </div>
                <div class="flex items-baseline justify-between gap-4 py-2.5">
                    <dt class="text-ink-soft">Nama</dt>
                    <dd class="text-right text-ink">{{ $t->member_name }}</dd>
                </div>
                <div class="flex items-baseline justify-between gap-4 py-2.5">
                    <dt class="text-ink-soft">Jenis</dt>
                    <dd class="text-right"><x-ui.status-badge :status="$t->type" /></dd>
                </div>
                <div class="flex items-baseline justify-between gap-4 py-2.5">
                    <dt class="text-ink-soft">Keterangan</dt>
                    <dd class="text-right text-ink">{{ $t->description }}</dd>
                </div>
            </dl>

            <div class="border-t border-hairline bg-ivory/60 px-6 py-4">
                <div class="flex items-baseline justify-between gap-4">
                    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-soft">Nominal</p>
                    <p class="text-xl font-semibold tabular-nums text-ink">
                        <x-ui.money :amount="$t->amount" />
                    </p>
                </div>
                <div class="mt-1 flex items-baseline justify-between gap-4">
                    <p class="text-xs text-ink-soft">Saldo setelah transaksi</p>
                    <p class="text-sm tabular-nums text-ink-soft">
                        <x-ui.money :amount="$t->balance_after" />
                    </p>
                </div>
            </div>

            <footer class="border-t border-hairline px-6 py-3 text-center">
                <p class="text-[11px] uppercase tracking-[0.14em] text-ink-soft">
                    Dokumen sah — jangan diubah
                </p>
            </footer>
        </article>

        <div class="flex justify-center print:hidden">
            <x-ui.button type="button" variant="secondary" onclick="window.print()">
                Cetak bukti
            </x-ui.button>
        </div>
    @endif
</div>
