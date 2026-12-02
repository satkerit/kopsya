@props([
    'label' => 'Filter',
    'count' => null,
    'countLabel' => 'hasil',
])

{{-- Filter bar: label terlihat, jumlah hasil, dan slot kontrol yang bisa di-tab. --}}
<section
    role="search"
    aria-label="{{ $label }}"
    {{ $attributes->merge(['class' => 'rounded-lg border border-hairline bg-surface p-4 sm:p-5']) }}
>
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-soft">{{ $label }}</h2>

        <div class="flex items-center gap-3">
            @if ($count !== null)
                <p class="text-xs tabular-nums text-ink-soft" aria-live="polite">
                    <span class="font-semibold text-ink">{{ number_format((int) $count, 0, ',', '.') }}</span>
                    {{ $countLabel }}
                </p>
            @endif

            @isset($reset)
                {{ $reset }}
            @endisset
        </div>
    </div>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        {{ $slot }}
    </div>
</section>
