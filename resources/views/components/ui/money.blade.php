@props([
    'amount' => '0.00',
    'currency' => 'Rp',
    'tone' => 'default',
])

@php
    $raw = ltrim((string) $amount, '+');
    $negative = str_starts_with($raw, '-');
    $unsigned = ltrim($raw, '-');
    [$intPart, $decPart] = array_pad(explode('.', $unsigned, 2), 2, '00');
    $intPart = $intPart === '' ? '0' : $intPart;
    $decPart = str_pad(substr($decPart, 0, 2), 2, '0');
    $grouped = strrev(implode('.', str_split(strrev($intPart), 3)));

    $toneClass = match ($tone) {
        'debit' => 'text-debit',
        'kredit' => 'text-kredit',
        default => 'text-ink',
    };
@endphp

<span {{ $attributes->merge(['class' => "tabular-nums font-medium {$toneClass}"]) }}>{{ $negative ? '-' : '' }}{{ $currency }} {{ $grouped }},{{ $decPart }}</span>
