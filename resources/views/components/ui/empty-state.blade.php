@props([
    'title' => 'Belum ada data',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'rounded-lg border border-dashed border-hairline bg-surface px-6 py-10 text-center']) }}>
    <svg class="mx-auto h-10 w-10 text-accent/40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M4 7.5A2.5 2.5 0 0 1 6.5 5h11A2.5 2.5 0 0 1 20 7.5v9a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 16.5v-9Z" />
        <path stroke-linecap="round" d="M8 10h8M8 13.5h5" />
    </svg>

    <p class="mt-3 text-sm font-semibold text-ink">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 text-xs text-ink-soft">{{ $description }}</p>
    @endif

    @isset($action)
        <div class="mt-4">
            {{ $action }}
        </div>
    @endisset
</div>
