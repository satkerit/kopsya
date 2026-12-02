@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
])

@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-md font-semibold transition-colors duration-150 '
        .'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent '
        .'disabled:cursor-not-allowed disabled:opacity-50';

    $sizes = [
        'sm' => 'px-2.5 py-1.5 text-xs',
        'md' => 'px-4 py-2 text-sm',
    ];

    $variants = [
        'primary' => 'bg-accent text-white hover:bg-accent-hover',
        'secondary' => 'border border-hairline bg-surface text-ink hover:bg-ivory',
        'ghost' => 'text-ink-soft hover:bg-ivory hover:text-ink',
        'danger' => 'bg-danger text-white hover:bg-danger/90',
        'link' => 'px-0 text-accent hover:text-accent-hover hover:underline underline-offset-4',
    ];

    $classes = $base.' '.($sizes[$size] ?? $sizes['md']).' '.($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
