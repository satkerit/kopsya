@props([
    'variant' => 'raised',
    'title' => null,
    'subtitle' => null,
])

@php
    $variants = [
        'flat' => 'border border-hairline bg-surface',
        'raised' => 'border border-hairline bg-surface shadow-sm',
        'inverse' => 'border border-forest bg-forest text-ivory',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'rounded-lg '.($variants[$variant] ?? $variants['raised'])]) }}>
    @if ($title)
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-hairline px-5 py-4">
            <div class="min-w-0">
                <h2 class="text-sm font-semibold text-ink">{{ $title }}</h2>
                @if ($subtitle)
                    <p class="mt-0.5 text-xs text-ink-soft">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex shrink-0 items-center gap-2">{{ $actions }}</div>
            @endisset
        </div>
    @endif

    <div class="{{ $title ? 'px-5 py-4' : '' }}">
        {{ $slot }}
    </div>
</div>
