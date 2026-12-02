@props([
    'steps' => [],
    'current' => 1,
])

@php
    $current = (int) $current;
@endphp

<nav aria-label="Langkah formulir">
    <ol class="flex flex-wrap items-center gap-2 sm:gap-3">
        @foreach ($steps as $index => $label)
            @php
                $number = $index + 1;
                $isCurrent = $number === $current;
                $isDone = $number < $current;
            @endphp

            <li
                class="flex items-center gap-2"
                @if ($isCurrent) aria-current="step" @endif
            >
                <span
                    class="grid h-7 w-7 shrink-0 place-items-center rounded-full border text-xs font-semibold tabular-nums
                        {{ $isDone
                            ? 'border-accent bg-accent text-white'
                            : ($isCurrent ? 'border-accent bg-accent-soft text-accent' : 'border-hairline bg-surface text-ink-soft') }}"
                    aria-hidden="true"
                >
                    @if ($isDone)
                        &#10003;
                    @else
                        {{ $number }}
                    @endif
                </span>

                <span class="text-xs font-medium {{ $isCurrent ? 'text-ink' : 'text-ink-soft' }}">
                    {{ $label }}
                    <span class="sr-only">
                        {{ $isDone ? '(selesai)' : ($isCurrent ? '(langkah saat ini)' : '') }}
                    </span>
                </span>

                @unless ($loop->last)
                    <span class="mx-1 h-px w-4 bg-hairline sm:w-8" aria-hidden="true"></span>
                @endunless
            </li>
        @endforeach
    </ol>
</nav>
