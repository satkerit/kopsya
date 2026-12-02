<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title.' — '.config('app.name', 'Kopsya') : config('app.name', 'Kopsya') }}</title>

        @fonts

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @else
            <style>
                :root {
                    --color-ink: #0b1f1a;
                    --color-paper: #faf8f3;
                    --color-accent: #0f5c49;
                    --color-accent-hover: #0a3d31;
                    --color-debit: #8a4b1e;
                    --color-kredit: #1d4e7a;
                }
                body { font-family: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif; background: var(--color-paper); color: var(--color-ink); margin: 0; }
                h1 { font-family: 'Instrument Serif', ui-serif, Georgia, serif; font-weight: 400; }
                .tabular-nums { font-variant-numeric: tabular-nums; }
                :focus-visible { outline: 2px solid var(--color-accent); outline-offset: 2px; }
            </style>
        @endif
    </head>
    <body class="min-h-screen bg-paper text-ink antialiased">
        <a
            href="#main-content"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-accent focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white print:hidden"
        >
            Lewati ke konten utama
        </a>

        @php
            $appName = config('app.name', 'Kopsya');
            $monogram = collect(preg_split('/\s+/', trim($appName)))
                ->filter()
                ->take(2)
                ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
                ->implode('');
            $monogram = $monogram !== '' ? $monogram : 'K';

            $userInitials = collect(preg_split('/\s+/', trim((string) optional(auth()->user())->name)))
                ->filter()
                ->take(2)
                ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
                ->implode('');

            $activeBranchId = (int) session(\App\Http\Middleware\EnsureActiveBranchSelected::SESSION_KEY);
            $grantedPermissions = [];

            if (auth()->check() && $activeBranchId > 0) {
                $grantedPermissions = app(\App\Domain\Security\ScopeAwareRbacService::class)
                    ->permissionsFor((int) auth()->id(), $activeBranchId);
            }

            $canSeeMenu = static function (array $item) use ($grantedPermissions, $activeBranchId): bool {
                if (! Route::has($item['route'])) {
                    return false;
                }

                $required = $item['permissions'] ?? null;
                if ($required === null) {
                    return true;
                }

                if ($activeBranchId <= 0) {
                    return false;
                }

                foreach ((array) $required as $permission) {
                    if (in_array($permission, $grantedPermissions, true)) {
                        return true;
                    }
                }

                return false;
            };

            $navGroups = [
                [
                    'label' => 'Operasional',
                    'items' => [
                        ['route' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard', 'active' => 'dashboard'],
                        ['route' => 'teller.index', 'label' => 'Teller', 'icon' => 'teller', 'active' => 'teller.*', 'permissions' => ['teller.transaction.create', 'teller.interbranch.withdrawal', 'teller.passbook.view', 'teller.slip.view']],
                        ['route' => 'members.index', 'label' => 'Anggota (CIF)', 'icon' => 'members', 'active' => 'members.*', 'permissions' => ['member.cif.view']],
                    ],
                ],
                [
                    'label' => 'Pembiayaan',
                    'items' => [
                        ['route' => 'financing-products.index', 'label' => 'Produk Pembiayaan', 'icon' => 'financing', 'active' => 'financing-products.*', 'permissions' => ['financing.product.view']],
                        ['route' => 'financing.apply', 'label' => 'Pengajuan Pembiayaan', 'icon' => 'financing', 'active' => ['financing.apply', 'financing.simulate', 'financing.approvals', 'financing.disburse', 'financing.cashier'], 'permissions' => ['financing.application.create', 'financing.application.approve', 'financing.disbursement.create', 'financing.installment.create']],
                    ],
                ],
                [
                    'label' => 'Simpanan',
                    'items' => [
                        ['route' => 'saving-products.index', 'label' => 'Produk Simpanan', 'icon' => 'saving', 'active' => 'saving-products.*', 'permissions' => ['saving.product.view']],
                        ['route' => 'saving-accounts.index', 'label' => 'Rekening Simpanan', 'icon' => 'saving', 'active' => 'saving-accounts.*', 'permissions' => ['saving.account.open']],
                    ],
                ],
                [
                    'label' => 'Akuntansi',
                    'items' => [
                        ['route' => 'accounting.journals', 'label' => 'Jurnal Umum', 'icon' => 'journal', 'active' => 'accounting.journals*', 'permissions' => ['accounting.report.view', 'accounting.journal.create', 'accounting.journal.reverse.approve']],
                        ['route' => 'accounting.ledger', 'label' => 'Buku Besar', 'icon' => 'ledger', 'active' => 'accounting.ledger', 'permissions' => ['accounting.report.view']],
                        ['route' => 'reports.dashboard', 'label' => 'Laporan Keuangan', 'icon' => 'reports', 'active' => 'reports.*', 'permissions' => ['accounting.report.view']],
                        ['route' => 'closing.shu', 'label' => 'Closing & SHU', 'icon' => 'closing', 'active' => 'closing.*', 'permissions' => ['closing.eod.execute', 'closing.eom.execute', 'closing.eoy.execute']],
                    ],
                ],
                [
                    'label' => 'Administrasi',
                    'items' => [
                        ['route' => 'parameters.index', 'label' => 'Parameter Sistem', 'icon' => 'settings', 'active' => 'parameters.*', 'permissions' => ['parameter.view']],
                        ['route' => 'admin.users.index', 'label' => 'Manajemen User', 'icon' => 'users', 'active' => 'admin.users.*', 'permissions' => ['security.user.manage']],
                        ['route' => 'admin.roles.index', 'label' => 'Manajemen Role', 'icon' => 'shield', 'active' => 'admin.roles.*', 'permissions' => ['security.role.manage']],
                        ['route' => 'admin.branches.index', 'label' => 'Manajemen Cabang', 'icon' => 'branch', 'active' => 'admin.branches.*', 'permissions' => ['security.branch.manage']],
                    ],
                ],
            ];
        @endphp

        <div
            x-data="{ sidebarOpen: false, collapsed: localStorage.getItem('kopsya.sidebar') === 'rail' }"
            x-effect="localStorage.setItem('kopsya.sidebar', collapsed ? 'rail' : 'full')"
            class="flex min-h-screen"
        >
            {{-- Latar gelap untuk sidebar mobile --}}
            <div
                x-show="sidebarOpen"
                x-on:click="sidebarOpen = false"
                class="fixed inset-0 z-30 bg-ink/40 lg:hidden"
                style="display: none;"
                aria-hidden="true"
            ></div>

            <aside
                aria-label="Menu samping"
                :class="[
                    sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
                    collapsed ? 'lg:w-20' : 'lg:w-64'
                ]"
                class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-forest text-ivory transition-transform duration-150 lg:static print:hidden"
            >
                {{-- Monogram & wordmark --}}
                <div class="flex h-16 items-center gap-3 border-b border-white/10 px-4">
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-full border border-gold/60 font-display text-base leading-none text-ivory"
                        aria-hidden="true"
                    >
                        {{ $monogram }}
                    </span>

                    <div class="min-w-0 leading-tight" :class="collapsed ? 'lg:hidden' : ''">
                        <p class="truncate font-display text-lg text-white">{{ $appName }}</p>
                        <p class="truncate text-[11px] uppercase tracking-[0.14em] text-ivory/60">Koperasi Syariah</p>
                    </div>

                    <x-ui.button
                        type="button"
                        variant="ghost"
                        size="sm"
                        x-on:click="sidebarOpen = false"
                        class="ml-auto text-ivory hover:bg-white/10 hover:text-white lg:hidden"
                        aria-label="Tutup navigasi"
                    >
                        <x-ui.icon name="close" class="h-5 w-5" />
                    </x-ui.button>
                </div>

                <nav aria-label="Navigasi utama" class="flex-1 space-y-4 overflow-y-auto overflow-x-hidden px-2 py-4 text-sm">
                    @foreach ($navGroups as $group)
                        @php
                            $groupItems = collect($group['items'])->filter($canSeeMenu);
                        @endphp

                        @if ($groupItems->isNotEmpty())
                            <div>
                                <p class="px-2 pb-1 text-[10px] font-semibold uppercase tracking-[0.16em] text-ivory/45" :class="collapsed ? 'lg:hidden' : ''">
                                    {{ $group['label'] }}
                                </p>
                                <span class="mx-2 mb-2 hidden h-px bg-white/15" :class="collapsed ? 'lg:block' : 'lg:hidden'" aria-hidden="true"></span>

                                <ul class="space-y-0.5">
                                    @foreach ($groupItems as $item)
                                        @php $isActive = request()->routeIs(...(array) $item['active']); @endphp
                                        <li>
                                            <a
                                                href="{{ route($item['route']) }}"
                                                @if ($isActive) aria-current="page" @endif
                                                title="{{ $item['label'] }}"
                                                :class="collapsed ? 'lg:justify-center lg:px-0' : ''"
                                                class="relative flex items-center gap-3 rounded-md px-2.5 py-2 font-medium transition-colors duration-150 {{ $isActive ? 'bg-white/10 text-white' : 'text-ivory/75 hover:bg-white/5 hover:text-white' }}"
                                            >
                                                @if ($isActive)
                                                    <span class="absolute inset-y-1 left-0 w-0.5 rounded-full bg-gold" aria-hidden="true"></span>
                                                @endif

                                                <x-ui.icon :name="$item['icon']" class="h-5 w-5 opacity-90" />

                                                <span class="truncate" :class="collapsed ? 'lg:hidden' : ''">{{ $item['label'] }}</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    @endforeach
                </nav>

                <div class="border-t border-white/10 p-2">
                    <button
                        type="button"
                        x-on:click="collapsed = !collapsed"
                        class="hidden w-full items-center gap-3 rounded-md px-2.5 py-2 text-xs font-medium text-ivory/70 transition-colors hover:bg-white/5 hover:text-white lg:flex"
                        x-bind:aria-label="collapsed ? 'Lebarkan menu' : 'Sempitkan menu'"
                        x-bind:aria-expanded="!collapsed"
                    >
                        <x-ui.icon name="collapse" class="h-5 w-5 transition-transform duration-150" x-bind:class="collapsed ? 'rotate-180' : ''" />
                        <span :class="collapsed ? 'lg:hidden' : ''">Sempitkan menu</span>
                    </button>

                    <p class="px-2.5 pb-1 pt-2 text-[10px] uppercase tracking-[0.14em] text-ivory/35" :class="collapsed ? 'lg:hidden' : ''">
                        Core Banking · SAK Syariah
                    </p>
                </div>
            </aside>

            <div class="flex min-w-0 flex-1 flex-col">
                <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-hairline bg-surface/95 px-4 backdrop-blur sm:px-6 print:hidden">
                    <x-ui.button
                        type="button"
                        variant="ghost"
                        size="sm"
                        x-on:click="sidebarOpen = true"
                        class="lg:hidden"
                        aria-label="Buka navigasi"
                    >
                        <x-ui.icon name="menu" class="h-5 w-5" />
                    </x-ui.button>

                    <p class="hidden min-w-0 truncate text-xs uppercase tracking-[0.14em] text-ink-soft md:block">
                        Sistem Akuntansi Koperasi Syariah
                    </p>

                    <div class="ml-auto flex items-center gap-2 sm:gap-3">
                        @auth
                            <livewire:shared.branch-switcher />

                            <span class="hidden h-8 w-px bg-hairline sm:block" aria-hidden="true"></span>

                            <details class="group relative">
                                <summary
                                    class="flex cursor-pointer list-none items-center gap-2 rounded-md px-1.5 py-1 hover:bg-ivory [&::-webkit-details-marker]:hidden"
                                >
                                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full border border-gold/60 bg-forest text-[11px] font-semibold text-ivory" aria-hidden="true">
                                        {{ $userInitials !== '' ? $userInitials : 'U' }}
                                    </span>
                                    <span class="hidden max-w-[10rem] truncate text-sm font-medium text-ink sm:block">
                                        {{ auth()->user()->name }}
                                    </span>
                                </summary>

                                <div class="absolute right-0 z-30 mt-2 w-60 rounded-lg border border-hairline bg-surface p-2 shadow-lg">
                                    <div class="border-b border-hairline px-2 pb-2">
                                        <p class="truncate text-sm font-semibold text-ink">{{ auth()->user()->name }}</p>
                                        <p class="truncate text-xs text-ink-soft">{{ auth()->user()->email }}</p>
                                    </div>

                                    @if (Route::has('logout'))
                                        <form method="POST" action="{{ route('logout') }}" class="pt-2">
                                            @csrf
                                            <x-ui.button type="submit" variant="ghost" size="sm" class="w-full justify-start">
                                                <x-ui.icon name="logout" class="h-4 w-4" />
                                                Keluar
                                            </x-ui.button>
                                        </form>
                                    @endif
                                </div>
                            </details>
                        @endauth
                    </div>
                </header>

                <main id="main-content" tabindex="-1" class="flex-1 px-4 py-8 sm:px-6 lg:px-8 print:p-0">
                    <div class="mx-auto w-full max-w-7xl 2xl:max-w-[96rem] print:max-w-none">
                        {{ $slot }}
                    </div>
                </main>
            </div>
        </div>

        <x-ui.toast />
    </body>
</html>
