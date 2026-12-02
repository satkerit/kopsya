@props([
    'caption' => null,
    'density' => 'comfortable',
    'zebra' => true,
])

@php
    $cellPadding = $density === 'compact' ? 'px-3 py-2' : 'px-4 py-3';
    $rowClass = $zebra
        ? 'odd:bg-surface even:bg-ivory/40 hover:bg-accent-soft/40'
        : 'hover:bg-accent-soft/40';
@endphp

{{-- Tabel data: selalu kirim `caption` dan gunakan scope="col" pada setiap <th>. --}}
<div {{ $attributes->merge(['class' => 'overflow-hidden rounded-lg border border-hairline bg-surface']) }}>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-hairline text-sm">
            @if ($caption)
                <caption class="sr-only">{{ $caption }}</caption>
            @endif

            @isset($head)
                <thead class="bg-ivory/70 text-left text-[11px] font-semibold uppercase tracking-[0.12em] text-ink-soft">
                    {{ $head }}
                </thead>
            @endisset

            <tbody class="divide-y divide-hairline text-ink">
                @if ($slot->isEmpty())
                    <tr>
                        <td class="{{ $cellPadding }} py-10 text-center text-sm text-ink-soft">Tidak ada data.</td>
                    </tr>
                @else
                    {{ $slot }}
                @endif
            </tbody>

            @isset($foot)
                <tfoot class="border-t border-hairline bg-ivory/70 text-xs font-medium text-ink-soft">
                    {{ $foot }}
                </tfoot>
            @endisset
        </table>
    </div>
</div>
