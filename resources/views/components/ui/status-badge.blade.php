@props([
    'status' => null,
    'variant' => null,
    'label' => null,
])

@php
    $resolvedVariant = $variant ?? ($status !== null ? \App\Support\Labels::tone($status) : 'neutral');
    $resolvedLabel = $label ?? ($status !== null ? \App\Support\Labels::status($status) : null);

    $classes = match ($resolvedVariant) {
        'success' => 'border-success/25 bg-success/10 text-success',
        'warning' => 'border-warning/25 bg-warning/10 text-warning',
        'danger' => 'border-danger/25 bg-danger/10 text-danger',
        'info' => 'border-kredit/25 bg-kredit/10 text-kredit',
        default => 'border-hairline bg-ivory text-ink-soft',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-sm border px-2 py-0.5 text-xs font-medium {$classes}"]) }}>
    {{ $resolvedLabel ?? $slot }}
</span>
