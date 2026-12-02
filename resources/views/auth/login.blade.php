<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Masuk — {{ config('app.name', 'Kopsya') }}</title>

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
                }
                body { font-family: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif; background: var(--color-paper); color: var(--color-ink); margin: 0; }
                h1 { font-family: 'Instrument Serif', ui-serif, Georgia, serif; font-weight: 400; }
                :focus-visible { outline: 2px solid var(--color-accent); outline-offset: 2px; }
            </style>
        @endif
    </head>
    <body class="flex min-h-screen items-center justify-center bg-paper px-4 py-12 text-ink antialiased">
        <div class="w-full max-w-sm">
            <div class="mb-6 text-center">
                <span class="mx-auto mb-3 block h-px w-10 bg-gold" aria-hidden="true"></span>
                <h1 class="font-display text-2xl leading-tight text-ink">{{ config('app.name', 'Kopsya Core') }}</h1>
                <p class="mt-1 text-xs text-slate-600">Sistem Core Koperasi Syariah Multi-Cabang</p>
            </div>

            <div class="rounded-md border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-sm font-semibold text-ink">Masuk ke Akun Anda</h2>
                <p class="mt-0.5 text-xs text-slate-500">Gunakan email institusi yang terdaftar.</p>

                @if (session('status'))
                    <div class="mt-4 rounded-md border border-emerald-200 bg-emerald-50 p-2.5 text-xs text-emerald-800" role="status">
                        {{ session('status') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" class="mt-4 space-y-4">
                    @csrf

                    <x-ui.form-field label="Email" for="email" :error="$errors->first('email')" required>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            aria-required="true"
                            autofocus
                            autocomplete="username"
                            aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                            @if ($errors->has('email')) aria-describedby="email-error" @endif
                            class="w-full rounded-md border border-slate-300 bg-white px-3 py-1.5 text-sm text-ink placeholder-slate-400 focus:border-accent focus:ring-1 focus:ring-accent"
                        >
                    </x-ui.form-field>

                    <x-ui.form-field label="Kata Sandi" for="password" :error="$errors->first('password')" required>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            required
                            aria-required="true"
                            autocomplete="current-password"
                            aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                            @if ($errors->has('password')) aria-describedby="password-error" @endif
                            class="w-full rounded-md border border-slate-300 bg-white px-3 py-1.5 text-sm text-ink placeholder-slate-400 focus:border-accent focus:ring-1 focus:ring-accent"
                        >
                    </x-ui.form-field>

                    <div class="flex items-center justify-between text-xs">
                        <label class="flex items-center gap-2 text-slate-700">
                            <input
                                type="checkbox"
                                name="remember"
                                class="rounded border-slate-300 text-accent focus:ring-accent"
                            >
                            Ingat sesi ini
                        </label>
                    </div>

                    <x-ui.button type="submit" size="md" class="w-full">
                        Masuk
                    </x-ui.button>
                </form>

                @if (! app()->isProduction() && $devRoles->isNotEmpty())
                    <div class="mt-6 border-t border-dashed border-amber-300 pt-4">
                        <div class="mb-3 flex items-center gap-2">
                            <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-amber-800">Dev</span>
                            <p class="text-xs font-medium text-amber-900">Shortcut login per role</p>
                        </div>
                        <p class="mb-3 text-[11px] leading-relaxed text-slate-500">Hanya tampil di lingkungan non-production. Klik role untuk masuk sebagai pengguna demo.</p>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach ($devRoles as $role)
                                <form method="POST" action="{{ route('dev.login-as', $role->code) }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="w-full rounded-md border border-amber-200 bg-amber-50 px-2 py-1.5 text-left text-[11px] font-medium text-amber-950 hover:bg-amber-100 focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-1"
                                    >
                                        {{ $role->name }}
                                    </button>
                                </form>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <p class="mt-6 text-center text-xs text-slate-500">
                Sesi tidak aktif otomatis ditutup setelah batas waktu.
            </p>
        </div>
    </body>
</html>
