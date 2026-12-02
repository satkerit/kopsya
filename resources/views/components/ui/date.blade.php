{{--
    Tanggal yang terbaca manusia, dengan atribut <time> yang benar.

    <x-ui.date :value="$entry->transaction_date" />
    <x-ui.date :value="$entry->created_at" with-time />
--}}
@props([
    'value' => null,
    'withTime' => false,
    'fallback' => '—',
])

@php
    try {
        $date = $value ? \Illuminate\Support\Carbon::parse($value) : null;
    } catch (\Throwable) {
        $date = null;
    }
@endphp

@if ($date)
    <time {{ $attributes->merge(['class' => 'whitespace-nowrap tabular-nums']) }} datetime="{{ $date->toIso8601String() }}">
        {{ $date->translatedFormat('d M Y') }}@if ($withTime){{ ' · '.$date->format('H:i') }}@endif
    </time>
@else
    <span {{ $attributes->merge(['class' => 'text-ink-soft/70']) }}>{{ $fallback }}</span>
@endif
