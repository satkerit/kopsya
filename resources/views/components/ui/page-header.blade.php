@props([
    'title',
    'subtitle' => null,
    'eyebrow' => null,
    'breadcrumbs' => [],
])

<header {{ $attributes->merge(['class' => 'flex flex-col gap-3 pb-1 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div class="min-w-0">
        @if (! empty($breadcrumbs))
            <nav aria-label="Breadcrumb" class="mb-1.5 flex flex-wrap items-center gap-1.5 text-xs text-ink-soft">
                @foreach ($breadcrumbs as $crumb)
                    @if (! $loop->first)
                        <span aria-hidden="true">/</span>
                    @endif
                    @if (isset($crumb['url']))
                        <a href="{{ $crumb['url'] }}" class="rounded hover:text-ink">{{ $crumb['label'] }}</a>
                    @else
                        <span class="font-medium text-ink" aria-current="page">{{ $crumb['label'] }}</span>
                    @endif
                @endforeach
            </nav>
        @endif

        @if ($eyebrow)
            <p class="mb-1.5 text-[11px] font-semibold uppercase tracking-[0.16em] text-warning">{{ $eyebrow }}</p>
        @endif

        <span class="mb-2 block h-px w-8 bg-gold" aria-hidden="true"></span>

        <h1 class="font-display text-2xl leading-tight text-ink sm:text-[28px]">{{ $title }}</h1>

        @if ($subtitle)
            <p class="mt-1 max-w-prose text-sm text-ink-soft">{{ $subtitle }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex shrink-0 flex-wrap items-center gap-2">
            {{ $actions }}
        </div>
    @endisset
</header>
