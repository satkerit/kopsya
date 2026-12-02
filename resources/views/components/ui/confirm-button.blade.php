@props([
    'action',
    'title' => 'Konfirmasi tindakan',
    'text' => 'Apakah Anda yakin ingin melanjutkan?',
    'confirmText' => 'Ya, lanjutkan',
    'cancelText' => 'Batal',
    'tone' => 'danger',
    'icon' => 'warning',
    'variant' => 'secondary',
    'size' => 'sm',
])

@php
    $base = 'inline-flex items-center justify-center gap-1.5 rounded-md font-semibold transition-colors duration-150 '
        .'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent '
        .'disabled:cursor-not-allowed disabled:opacity-50';

    $sizes = [
        'sm' => 'px-2.5 py-1.5 text-xs',
        'md' => 'px-4 py-2 text-sm',
    ];

    $variants = [
        'primary' => 'bg-accent text-white hover:bg-accent-hover',
        'secondary' => 'border border-hairline bg-surface text-ink hover:bg-ivory',
        'danger' => 'border border-danger/30 bg-danger/5 text-danger hover:bg-danger/10',
        'danger-solid' => 'bg-danger text-white hover:bg-danger/90',
    ];

    $classes = $base.' '.($sizes[$size] ?? $sizes['sm']).' '.($variants[$variant] ?? $variants['secondary']);
@endphp

<button
    type="button"
    x-data="{ busy: false }"
    x-bind:disabled="busy"
    x-on:click="busy = true; window.kopsyaConfirm({
        title: @js($title),
        text: @js($text),
        confirmText: @js($confirmText),
        cancelText: @js($cancelText),
        tone: @js($tone),
        icon: @js($icon),
    }).then((confirmed) => {
        if (! confirmed) { busy = false; return; }
        Promise.resolve($wire.{{ $action }}).finally(() => { busy = false; });
    })"
    {{ $attributes->merge(['class' => $classes]) }}
>
    <span x-show="! busy">{{ $slot }}</span>
    <span x-show="busy" x-cloak class="inline-flex items-center gap-1.5">
        <svg class="h-3 w-3 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity="0.25" stroke-width="3" />
            <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
        </svg>
        Memproses…
    </span>
</button>
