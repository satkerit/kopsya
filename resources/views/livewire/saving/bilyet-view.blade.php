<div class="space-y-6">
    <x-ui.page-header eyebrow="Simpanan Berjangka" title="Bilyet Deposito" subtitle="Cetak/lihat bilyet deposito anggota." :breadcrumbs="[['label' => 'Rekening Simpanan', 'route' => 'saving-accounts.index'], ['label' => 'Bilyet']]" />

    <div class="mx-auto max-w-3xl rounded-lg border border-slate-300 bg-white p-8 shadow-sm print:border-black print:shadow-none">
        <div class="flex items-start justify-between border-b border-slate-200 pb-4">
            <div>
                <p class="text-xs uppercase tracking-wider text-slate-500">Bilyet Simpanan Berjangka / Deposito</p>
                <h2 class="text-xl font-semibold text-ink">{{ $account->branch?->name }}</h2>
            </div>
            <div class="text-right">
                <p class="text-xs text-slate-500">Nomor Bilyet</p>
                <p class="font-mono text-lg font-semibold text-ink">{{ $account->bilyet_number }}</p>
            </div>
        </div>

        <dl class="mt-6 grid gap-4 sm:grid-cols-2 text-sm">
            <div><dt class="text-slate-500">Nama Anggota</dt><dd class="font-medium text-ink">{{ $account->member?->name }}</dd></div>
            <div><dt class="text-slate-500">CIF</dt><dd class="font-mono text-ink">{{ $account->member?->cif }}</dd></div>
            <div><dt class="text-slate-500">No. Rekening</dt><dd class="font-mono text-ink">{{ $account->account_number }}</dd></div>
            <div><dt class="text-slate-500">Produk</dt><dd class="text-ink">{{ $account->product?->name }} ({{ $account->product?->akad_type->value }})</dd></div>
            <div><dt class="text-slate-500">Nominal</dt><dd class="font-semibold tabular-nums text-ink">Rp {{ number_format((float) $account->balance, 2, ',', '.') }}</dd></div>
            <div><dt class="text-slate-500">Jangka Waktu</dt><dd class="text-ink">{{ $account->term_months }} bulan</dd></div>
            <div><dt class="text-slate-500">Tanggal Pembukaan</dt><dd class="text-ink">{{ $account->opened_at?->format('d/m/Y') }}</dd></div>
            <div><dt class="text-slate-500">Tanggal Jatuh Tempo</dt><dd class="text-ink">{{ $account->maturity_date?->format('d/m/Y') }}</dd></div>
            <div><dt class="text-slate-500">Mode ARO</dt><dd class="text-ink">{{ $account->aro_mode ?? '-' }}</dd></div>
            <div><dt class="text-slate-500">Status</dt><dd class="text-ink">{{ $account->status->value }}</dd></div>
        </dl>

        <div class="mt-8 flex justify-between border-t border-slate-200 pt-6 text-xs text-slate-500 print:hidden">
            <a href="{{ route('saving-accounts.index') }}" class="text-accent hover:underline">Kembali</a>
            <button type="button" onclick="window.print()" class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white hover:bg-accent-hover">Cetak Bilyet</button>
        </div>
    </div>
</div>