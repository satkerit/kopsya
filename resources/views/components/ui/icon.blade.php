{{--
    Ikon garis 24px. Dekoratif: selalu aria-hidden, sertakan teks/aria-label di sekitarnya.
    <x-ui.icon name="teller" class="h-5 w-5" />
--}}
@props([
    'name' => 'dot',
])

@php
    // Jangan bentrok dengan ukuran yang dikirim pemanggil (h-4 vs h-5).
    $hasSize = preg_match('/(?:^|\s)(?:h|size)-/', (string) $attributes->get('class')) === 1;
@endphp

<svg
    {{ $attributes->merge(['class' => $hasSize ? 'shrink-0' : 'h-5 w-5 shrink-0', 'aria-hidden' => 'true', 'focusable' => 'false']) }}
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="1.5"
>
    @switch($name)
        @case('dashboard')
            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 9.75 12 3.75l8.25 6v10.5H3.75V9.75Z" />
            <path stroke-linecap="round" d="M9.75 20.25v-6h4.5v6" />
            @break

        @case('members')
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5a3.75 3.75 0 0 0-7.5 0" />
            <circle cx="12" cy="9" r="3.25" />
            <path stroke-linecap="round" d="M4.5 19.5a3 3 0 0 1 2.2-2.9M19.5 19.5a3 3 0 0 0-2.2-2.9" />
            @break

        @case('saving')
            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 8.25h15v9.75a1.5 1.5 0 0 1-1.5 1.5H6a1.5 1.5 0 0 1-1.5-1.5V8.25Z" />
            <path stroke-linecap="round" d="M4.5 8.25V6.75A1.5 1.5 0 0 1 6 5.25h11.25" />
            <path stroke-linecap="round" d="M15.75 13.5h.01" />
            @break

        @case('financing')
            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 3.75h7.5l3.75 3.75v12.75H7.5V3.75Z" />
            <path stroke-linecap="round" d="M10.5 10.5h4.5M10.5 14.25h4.5M10.5 18h2.25" />
            @break

        @case('teller')
            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 8.25 12 4.5l8.25 3.75v1.5H3.75v-1.5Z" />
            <path stroke-linecap="round" d="M5.25 9.75v7.5M9.75 9.75v7.5M14.25 9.75v7.5M18.75 9.75v7.5M3.75 17.25h16.5v2.25H3.75v-2.25Z" />
            @break

        @case('journal')
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 3.75h11.25A1.5 1.5 0 0 1 18.75 5.25v15H7.5A1.5 1.5 0 0 1 6 18.75V3.75Z" />
            <path stroke-linecap="round" d="M9.75 8.25h5.25M9.75 12h5.25M9.75 15.75h3" />
            @break

        @case('ledger')
            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 6.75h15M4.5 12h15M4.5 17.25h15" />
            <path stroke-linecap="round" d="M7.5 4.5v1.5M16.5 16.5V18" />
            @break

        @case('reports')
            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 19.5V4.5M4.5 19.5h15" />
            <path stroke-linecap="round" d="M8.25 15.75v-3.5M12 15.75V8.25M15.75 15.75v-2" />
            @break

        @case('closing')
            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 4.5h10.5a1.5 1.5 0 0 1 1.5 1.5v13.5H5.25V6a1.5 1.5 0 0 1 1.5-1.5Z" />
            <path stroke-linecap="round" d="M8.25 9h7.5M8.25 12.75h4.5M14.25 16.5l1.5 1.5 3-3" />
            @break

        @case('settings')
            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 7.5h10.5M6.75 16.5h10.5" />
            <circle cx="9.75" cy="7.5" r="2.25" />
            <circle cx="14.25" cy="16.5" r="2.25" />
            @break

        @case('users')
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0ZM4.5 19.5a6 6 0 0 1 12 0" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M18 8.25a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0ZM18 19.5a4.5 4.5 0 0 0-3.75-4.43" />
            @break

        @case('shield')
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3.75 5.25 6.75v4.88c0 4.18 2.88 8.09 6.75 9.12 3.87-1.03 6.75-4.94 6.75-9.12V6.75L12 3.75Z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="m9.75 12.75 1.5 1.5 3-3.75" />
            @break

        @case('branch')
            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 20.25V7.5L12 3.75 19.5 7.5v12.75" />
            <path stroke-linecap="round" d="M9.75 20.25v-4.5h4.5v4.5M9 10.5h.01M15 10.5h.01" />
            @break

        @case('menu')
            <path stroke-linecap="round" d="M4.5 7.5h15M4.5 12h15M4.5 16.5h15" />
            @break

        @case('close')
            <path stroke-linecap="round" d="m6 6 12 12M18 6 6 18" />
            @break

        @case('collapse')
            <path stroke-linecap="round" stroke-linejoin="round" d="M14.25 8.25 9.75 12l4.5 3.75" />
            @break

        @case('logout')
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12H5.25m3-3-3 3 3 3" />
            <path stroke-linecap="round" d="M12 4.5h5.25A1.5 1.5 0 0 1 18.75 6v12a1.5 1.5 0 0 1-1.5 1.5H12" />
            @break

        @case('arrow-right')
            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12h15m-5.25-5.25L19.5 12l-5.25 5.25" />
            @break

        @default
            <circle cx="12" cy="12" r="3" />
    @endswitch
</svg>
