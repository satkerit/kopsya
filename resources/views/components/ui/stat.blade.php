@props([
    'label',
    'hint' => null,
    'href' => null,
    'linkLabel' => 'Lihat detail',
    'tone' => 'default',
])

@php
    $valueTone = match ($tone) {
        'debit' => 'text-debit',
        'kredit' => 'text-kredit',
        'success' => 'text-success',
        'danger' => 'text-danger',
        default => 'text-ink',
    };
@endphp

<div {{ $attributes->merge(['class' => 'relative overflow-hidden rounded-lg border border-hairline bg-surface p-5']) }}>
    <span class="absolute inset-x-0 top-0 h-px bg-gold/50" aria-hidden="true"></span>

    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-soft">{{ $label }}</p>

    <p class="mt-2 text-2xl font-semibold tabular-nums {{ $valueTone }}">
        @isset($value)
            {{ $value }}
        @else
            {{ $slot }}
        @endisset
    </p>

    <div class="mt-1 flex items-baseline justify-between gap-3">
        @if ($hint)
            <p class="text-xs text-ink-soft/80">{{ $hint }}</p>
        @else
            <span></span>
        @endif

        @if ($href)
            <a href="{{ $href }}" class="whitespace-nowrap text-xs font-semibold text-accent hover:text-accent-hover hover:underline underline-offset-4">
                {{ $linkLabel }}
            </a>
        @endif
    </div>
</div>
