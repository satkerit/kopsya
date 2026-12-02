@props([
    'code' => '500',
    'eyebrow' => 'Terjadi kesalahan',
    'title' => '',
    'description' => '',
    'tone' => 'neutral',
    'reference' => null,
    'retryAfter' => 0,
])

@php
    $appName = config('app.name', 'Koperasi Syariah');
    $monogram = collect(preg_split('/\s+/', trim((string) $appName)))
        ->filter()
        ->take(2)
        ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('');
    $monogram = $monogram !== '' ? $monogram : 'K';

    $reference = $reference ?: strtoupper(substr(sha1((string) ($_SERVER['REQUEST_URI'] ?? $code).'|'.$code), 0, 10));
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <title>{{ $code }} — {{ $eyebrow }} · {{ $appName }}</title>

        <style>
            :root {
                --ink: #0b1f1a;
                --ink-soft: #33463f;
                --paper: #faf8f3;
                --surface: #ffffff;
                --hairline: #e7e1d6;
                --forest: #0a3d31;
                --accent: #0f5c49;
                --gold: #b08d57;
                --tone: #0f5c49;
                --tone-soft: #e8f1ed;
                --radius: 20px;
                --display: 'Instrument Serif', 'Iowan Old Style', 'Palatino Linotype', Georgia, serif;
                --sans: 'Instrument Sans', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif;
            }

            * { box-sizing: border-box; }

            .tone-neutral { --tone: #0f5c49; --tone-soft: #e8f1ed; }
            .tone-danger { --tone: #a12a2a; --tone-soft: #f7e8e8; }
            .tone-warning { --tone: #8a6a2f; --tone-soft: #f6efe1; }
            .tone-info { --tone: #1d4e7a; --tone-soft: #e7eff7; }

            html, body { height: 100%; }

            body {
                margin: 0;
                padding: clamp(16px, 4vw, 48px);
                display: flex;
                align-items: center;
                justify-content: center;
                background:
                    radial-gradient(1200px 600px at 15% -10%, #eaf2ee 0%, transparent 60%),
                    radial-gradient(1000px 500px at 110% 110%, #f3ece0 0%, transparent 55%),
                    var(--paper);
                color: var(--ink);
                font-family: var(--sans);
                -webkit-font-smoothing: antialiased;
                line-height: 1.5;
                overflow-x: hidden;
            }

            /* Aurora lembut: dua bidang warna yang mengalir perlahan. */
            .aurora {
                position: fixed;
                inset: -20vmax;
                z-index: 0;
                pointer-events: none;
                background:
                    radial-gradient(closest-side, color-mix(in srgb, var(--tone) 16%, transparent), transparent) 12% 24% / 42vmax 42vmax no-repeat,
                    radial-gradient(closest-side, color-mix(in srgb, var(--gold) 14%, transparent), transparent) 88% 74% / 38vmax 38vmax no-repeat;
                filter: blur(10px);
                animation: drift 26s ease-in-out infinite alternate;
            }

            /* Garis buku besar yang sangat halus di latar. */
            .ledger {
                position: fixed;
                inset: 0;
                z-index: 0;
                pointer-events: none;
                opacity: .5;
                background-image:
                    linear-gradient(to right, transparent 0 calc(100% - 1px), rgba(11, 31, 26, .05) 100%),
                    linear-gradient(to bottom, transparent 0 calc(100% - 1px), rgba(11, 31, 26, .05) 100%);
                background-size: 64px 64px;
                mask-image: radial-gradient(ellipse at center, #000 25%, transparent 78%);
            }

            .shell {
                position: relative;
                z-index: 1;
                width: min(1080px, 100%);
            }

            .brand {
                display: flex;
                align-items: center;
                gap: 12px;
                margin-bottom: clamp(18px, 3vw, 28px);
                color: var(--ink-soft);
                font-size: 12px;
                letter-spacing: .14em;
                text-transform: uppercase;
            }

            .monogram {
                display: grid;
                place-items: center;
                width: 38px;
                height: 38px;
                border-radius: 50%;
                border: 1px solid color-mix(in srgb, var(--gold) 65%, transparent);
                background: var(--forest);
                color: var(--paper);
                font-family: var(--display);
                font-size: 15px;
                letter-spacing: .02em;
            }

            .brand strong {
                color: var(--ink);
                font-weight: 600;
                letter-spacing: .08em;
            }

            .brand-rule {
                flex: 1;
                height: 1px;
                background: linear-gradient(to right, var(--hairline), transparent);
            }

            .card {
                position: relative;
                display: grid;
                grid-template-columns: minmax(280px, 0.92fr) 1.08fr;
                border: 1px solid var(--hairline);
                border-radius: var(--radius);
                background: color-mix(in srgb, var(--surface) 88%, transparent);
                backdrop-filter: blur(14px);
                box-shadow: 0 40px 90px -50px rgba(11, 31, 26, .45), 0 2px 0 rgba(255, 255, 255, .8) inset;
                overflow: hidden;
                --mx: 50%;
                --my: 50%;
            }

            /* Sorotan mengikuti kursor, hanya di perangkat berpenunjuk. */
            .card::after {
                content: '';
                position: absolute;
                inset: 0;
                pointer-events: none;
                background: radial-gradient(420px circle at var(--mx) var(--my), rgba(176, 141, 87, .12), transparent 65%);
                opacity: 0;
                transition: opacity .3s ease;
            }

            .card:hover::after { opacity: 1; }

            .visual {
                position: relative;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
                gap: 28px;
                min-height: 340px;
                padding: clamp(26px, 4vw, 44px);
                background:
                    radial-gradient(120% 90% at 10% 0%, color-mix(in srgb, var(--tone) 88%, #000) 0%, var(--forest) 58%, #07291f 100%);
                color: var(--paper);
                overflow: hidden;
            }

            /* Cincin emas berputar pelan di belakang angka. */
            .visual::before {
                content: '';
                position: absolute;
                width: 340px;
                height: 340px;
                right: -110px;
                bottom: -120px;
                border-radius: 50%;
                border: 1px solid rgba(176, 141, 87, .35);
                box-shadow: 0 0 0 26px rgba(176, 141, 87, .07), 0 0 0 58px rgba(176, 141, 87, .05);
                animation: breathe 9s ease-in-out infinite;
            }

            .glyph {
                position: relative;
                display: grid;
                place-items: center;
                width: 52px;
                height: 52px;
                border-radius: 14px;
                border: 1px solid rgba(250, 248, 243, .18);
                background: rgba(250, 248, 243, .07);
                color: var(--paper);
            }

            .glyph svg { width: 26px; height: 26px; }

            .code {
                position: relative;
                font-family: var(--display);
                font-size: clamp(88px, 15vw, 152px);
                line-height: .82;
                letter-spacing: -.03em;
                background: linear-gradient(150deg, #fffdf8 10%, #e9d9bd 55%, var(--gold) 100%);
                -webkit-background-clip: text;
                background-clip: text;
                color: transparent;
                filter: drop-shadow(0 10px 24px rgba(0, 0, 0, .25));
                user-select: none;
            }

            .visual-meta {
                position: relative;
                display: flex;
                flex-wrap: wrap;
                gap: 8px;
                font-size: 11px;
                letter-spacing: .12em;
                text-transform: uppercase;
                color: rgba(250, 248, 243, .68);
            }

            .chip {
                padding: 5px 9px;
                border-radius: 999px;
                border: 1px solid rgba(250, 248, 243, .2);
            }

            .content {
                display: flex;
                flex-direction: column;
                justify-content: center;
                gap: 18px;
                padding: clamp(26px, 4.5vw, 48px);
            }

            .eyebrow {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                margin: 0;
                color: var(--tone);
                font-size: 11px;
                font-weight: 600;
                letter-spacing: .16em;
                text-transform: uppercase;
            }

            .eyebrow::before {
                content: '';
                width: 20px;
                height: 1px;
                background: currentColor;
            }

            h1 {
                margin: 0;
                font-family: var(--display);
                font-weight: 400;
                font-size: clamp(30px, 4.2vw, 44px);
                line-height: 1.08;
                letter-spacing: -.02em;
                max-width: 22ch;
            }

            .description {
                margin: 0;
                max-width: 46ch;
                color: var(--ink-soft);
                font-size: 14.5px;
            }

            .actions {
                display: flex;
                flex-wrap: wrap;
                gap: 10px;
                margin-top: 6px;
            }

            .btn {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                padding: 11px 18px;
                border-radius: 10px;
                border: 1px solid transparent;
                font-size: 13px;
                font-weight: 600;
                text-decoration: none;
                cursor: pointer;
                transition: transform .18s ease, box-shadow .18s ease, background-color .18s ease, border-color .18s ease;
            }

            .btn:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }

            .btn-primary {
                background: var(--forest);
                color: var(--paper);
                box-shadow: 0 10px 24px -14px rgba(10, 61, 49, .8);
            }

            .btn-primary:hover {
                background: #0d4a3b;
                transform: translateY(-2px);
                box-shadow: 0 16px 30px -16px rgba(10, 61, 49, .9);
            }

            .btn-primary svg { transition: transform .18s ease; }
            .btn-primary:hover svg { transform: translateX(3px); }

            .btn-ghost {
                background: var(--surface);
                border-color: var(--hairline);
                color: var(--ink);
            }

            .btn-ghost:hover { background: #f4f0e8; transform: translateY(-2px); }

            .btn[disabled] {
                opacity: .55;
                cursor: not-allowed;
                transform: none;
                box-shadow: none;
            }

            .notes {
                margin: 2px 0 0;
                padding: 14px 0 0;
                border-top: 1px dashed var(--hairline);
                list-style: none;
                display: grid;
                gap: 7px;
            }

            .notes li {
                position: relative;
                padding-left: 18px;
                color: var(--ink-soft);
                font-size: 12.5px;
            }

            .notes li::before {
                content: '';
                position: absolute;
                left: 4px;
                top: .55em;
                width: 4px;
                height: 4px;
                border-radius: 50%;
                background: var(--gold);
            }

            .footer {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 10px 18px;
                margin-top: 18px;
                padding: 0 4px;
                color: #6b7d76;
                font-size: 11.5px;
            }

            .reference {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                padding: 5px 8px 5px 10px;
                border: 1px solid var(--hairline);
                border-radius: 8px;
                background: rgba(255, 255, 255, .6);
                color: var(--ink-soft);
                font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
                letter-spacing: .06em;
            }

            .copy {
                appearance: none;
                border: 0;
                padding: 2px 6px;
                border-radius: 5px;
                background: transparent;
                color: var(--tone);
                font: inherit;
                font-family: var(--sans);
                font-size: 10.5px;
                font-weight: 700;
                letter-spacing: .08em;
                text-transform: uppercase;
                cursor: pointer;
            }

            .copy:hover { background: var(--tone-soft); }

            .spacer { margin-left: auto; }

            .countdown {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                color: var(--ink-soft);
            }

            .countdown strong {
                min-width: 1.6ch;
                color: var(--ink);
                font-variant-numeric: tabular-nums;
            }

            @keyframes drift {
                from { transform: translate3d(-2%, -1%, 0) scale(1); }
                to { transform: translate3d(3%, 2%, 0) scale(1.08); }
            }

            @keyframes breathe {
                0%, 100% { transform: scale(1); opacity: .9; }
                50% { transform: scale(1.06); opacity: 1; }
            }

            @media (max-width: 820px) {
                .card { grid-template-columns: 1fr; }
                .visual { min-height: 0; }
                .code { font-size: clamp(76px, 22vw, 120px); }
            }

            @media (prefers-reduced-motion: reduce) {
                *, *::before, *::after {
                    animation-duration: .01ms !important;
                    animation-iteration-count: 1 !important;
                    transition-duration: .01ms !important;
                }
            }
        </style>
    </head>
    <body class="tone-{{ $tone }}">
        <div class="aurora" aria-hidden="true"></div>
        <div class="ledger" aria-hidden="true"></div>

        <main class="shell">
            <header class="brand">
                <span class="monogram" aria-hidden="true">{{ $monogram }}</span>
                <strong>{{ $appName }}</strong>
                <span class="brand-rule" aria-hidden="true"></span>
                <span>Core Banking · SAK Syariah</span>
            </header>

            <section class="card" data-spotlight aria-labelledby="error-title">
                <div class="visual">
                    <span class="glyph" aria-hidden="true">
                        {{ $icon ?? '' }}
                    </span>

                    <p class="code" aria-hidden="true">{{ $code }}</p>

                    <div class="visual-meta">
                        <span class="chip">Kode HTTP {{ $code }}</span>
                        <span class="chip">{{ now()->format('d M Y · H:i') }}</span>
                    </div>
                </div>

                <div class="content">
                    <p class="eyebrow">{{ $eyebrow }}</p>

                    <h1 id="error-title">{{ $title }}</h1>

                    <p class="description">{{ $description }}</p>

                    <div class="actions">
                        {{ $actions }}
                    </div>

                    @isset($notes)
                        <ul class="notes">
                            {{ $notes }}
                        </ul>
                    @endisset
                </div>
            </section>

            <footer class="footer">
                <span class="reference">
                    REF {{ $reference }}
                    <button type="button" class="copy" data-copy="{{ $reference }}" aria-label="Salin kode referensi">Salin</button>
                </span>

                @if ($retryAfter > 0)
                    <span class="countdown" data-retry-after="{{ $retryAfter }}">
                        Coba lagi dalam <strong data-countdown>{{ $retryAfter }}</strong> detik
                    </span>
                @endif

                <span class="spacer"></span>
                <span>Sampaikan kode referensi di atas saat menghubungi administrator.</span>
            </footer>
        </main>

        <script>
            (function () {
                // Sorotan kartu mengikuti kursor pada perangkat berpenunjuk presisi.
                const card = document.querySelector('[data-spotlight]');
                if (card && window.matchMedia('(pointer: fine)').matches) {
                    card.addEventListener('pointermove', function (event) {
                        const rect = card.getBoundingClientRect();
                        card.style.setProperty('--mx', ((event.clientX - rect.left) / rect.width * 100) + '%');
                        card.style.setProperty('--my', ((event.clientY - rect.top) / rect.height * 100) + '%');
                    });
                }

                // Tombol salin kode referensi dengan umpan balik singkat.
                document.addEventListener('click', function (event) {
                    const button = event.target.closest('[data-copy]');
                    if (!button || !navigator.clipboard) return;

                    navigator.clipboard.writeText(button.dataset.copy || '').then(function () {
                        const original = button.textContent;
                        button.textContent = 'Tersalin';
                        setTimeout(function () { button.textContent = original; }, 1800);
                    });
                });

                // Hitung mundur tombol coba lagi untuk respons 429.
                const holder = document.querySelector('[data-retry-after]');
                const output = document.querySelector('[data-countdown]');
                const retry = document.querySelector('[data-retry-button]');

                if (holder && output) {
                    let remaining = Number(holder.dataset.retryAfter) || 0;

                    const tick = function () {
                        output.textContent = String(remaining);

                        if (remaining <= 0) {
                            if (retry) retry.removeAttribute('disabled');
                            clearInterval(timer);
                            return;
                        }

                        remaining--;
                    };

                    tick();
                    const timer = setInterval(tick, 1000);
                }
            })();
        </script>
    </body>
</html>
