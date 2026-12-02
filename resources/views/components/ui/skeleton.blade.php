@props([
    'lines' => 3,
    'label' => 'Memuat data…',
])

<div {{ $attributes }}>
    <div class="space-y-2" aria-hidden="true">
        @for ($line = 0; $line < (int) $lines; $line++)
            <div
                class="h-3 animate-pulse rounded-sm bg-hairline"
                style="width: {{ max(35, 100 - ($line * 15)) }}%"
            ></div>
        @endfor
    </div>

    <span class="sr-only" role="status">{{ $label }}</span>
</div>
