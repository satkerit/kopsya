<div class="space-y-8">
    <x-ui.page-header
        eyebrow="Operasional"
        title="Dashboard Operasional"
        :subtitle="$branch ? 'Ringkasan harian ' . $branch->name . ' (' . $branch->code . ')' : 'Ringkasan operasional harian Koperasi Syariah'"
        :breadcrumbs="[['label' => 'Dashboard']]"
    >
        <x-slot:actions>
            @if (\Illuminate\Support\Facades\Route::has('teller.index'))
                <x-ui.button :href="route('teller.index')" variant="primary">
                    Buka Teller
                    <x-ui.icon name="arrow-right" class="h-4 w-4" />
                </x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    {{-- Kartu hero: konteks kerja hari ini, tanpa angka karangan. --}}
    <x-ui.card variant="inverse" class="overflow-hidden">
        <div class="flex flex-col gap-6 px-6 py-6 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-gold">
                    Cabang aktif
                </p>
                <h2 class="mt-2 font-display text-3xl leading-tight text-white">
                    {{ $branch?->name ?? 'Belum ada cabang dipilih' }}
                </h2>
                <p class="mt-1 text-sm text-ivory/70">
                    @if ($branch)
                        Kode cabang <span class="font-mono">{{ $branch->code }}</span> ·
                    @endif
                    Hari buku <x-ui.date :value="now()" class="text-ivory/90" />
                </p>
            </div>

            <div class="shrink-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-ivory/60">Status periode hari ini</p>
                <div class="mt-2">
                    @if ($period)
                        <x-ui.status-badge :status="$period->status" />
                    @else
                        <x-ui.status-badge variant="warning" label="Belum dibuka" />
                    @endif
                </div>
            </div>
        </div>
    </x-ui.card>

    {{-- KPI dengan sumber query nyata. --}}
    <section aria-labelledby="ringkasan-hari-ini" class="space-y-3">
        <h2 id="ringkasan-hari-ini" class="text-xs font-semibold uppercase tracking-[0.14em] text-ink-soft">
            Ringkasan hari ini
        </h2>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            <x-ui.stat
                label="Jurnal hari ini"
                :href="\Illuminate\Support\Facades\Route::has('accounting.journals') ? route('accounting.journals') : null"
                link-label="Lihat jurnal"
                hint="Transaksi terposting pada tanggal buku ini"
            >
                {{ number_format($journalTodayCount, 0, ',', '.') }}
            </x-ui.stat>

            <x-ui.stat
                label="Antrean parameter"
                :href="\Illuminate\Support\Facades\Route::has('parameters.index') ? route('parameters.index') : null"
                link-label="Tinjau antrean"
                hint="Perubahan menunggu persetujuan checker"
            >
                {{ number_format($pendingParamsCount, 0, ',', '.') }}
            </x-ui.stat>

            <div class="relative flex flex-col justify-between overflow-hidden rounded-lg border border-hairline bg-surface p-5">
                <span class="absolute inset-x-0 top-0 h-px bg-gold/50" aria-hidden="true"></span>
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-soft">Buku cabang</p>
                <div class="mt-2">
                    @if ($period)
                        <x-ui.status-badge :status="$period->status" />
                    @else
                        <x-ui.status-badge variant="warning" label="Belum dibuka" />
                    @endif
                </div>
                <p class="mt-2 text-xs text-ink-soft/80">
                    {{ $period ? 'Periode buku tercatat untuk hari ini.' : 'Belum ada periode buku untuk hari ini.' }}
                </p>
            </div>
        </div>
    </section>

    {{-- Akses cepat: hanya route yang benar-benar terdaftar. --}}
    <x-ui.card title="Akses cepat" subtitle="Modul yang paling sering dibuka operator cabang">
        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
            @php
                $shortcuts = [
                    ['route' => 'accounting.journals', 'icon' => 'journal', 'label' => 'Daftar jurnal & posting', 'description' => 'Telusuri jurnal dan ajukan pembalik.'],
                    ['route' => 'accounting.ledger', 'icon' => 'ledger', 'label' => 'Buku besar', 'description' => 'Mutasi per akun COA.'],
                    ['route' => 'members.index', 'icon' => 'members', 'label' => 'Anggota (CIF)', 'description' => 'Daftarkan dan aktifkan anggota.'],
                    ['route' => 'parameters.index', 'icon' => 'settings', 'label' => 'Parameter sistem', 'description' => 'Nisbah, tarif, dan limit per cabang.'],
                ];
            @endphp

            @foreach ($shortcuts as $shortcut)
                @if (\Illuminate\Support\Facades\Route::has($shortcut['route']))
                    <a
                        href="{{ route($shortcut['route']) }}"
                        class="group flex items-start gap-3 rounded-md border border-hairline px-4 py-3 transition-colors hover:border-accent/40 hover:bg-accent-soft/40"
                    >
                        <span class="mt-0.5 grid h-9 w-9 shrink-0 place-items-center rounded-md bg-accent-soft text-accent">
                            <x-ui.icon :name="$shortcut['icon']" class="h-5 w-5" />
                        </span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-ink">{{ $shortcut['label'] }}</span>
                            <span class="mt-0.5 block text-xs text-ink-soft">{{ $shortcut['description'] }}</span>
                        </span>
                        <x-ui.icon name="arrow-right" class="ml-auto mt-2 h-4 w-4 text-ink-soft/50 transition-transform group-hover:translate-x-0.5" />
                    </a>
                @endif
            @endforeach
        </div>
    </x-ui.card>
</div>
