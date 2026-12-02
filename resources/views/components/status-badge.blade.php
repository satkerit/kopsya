@props(['status' => '', 'label' => null])
@php
    $text = $label ?? $status;
    $classes = match (strtoupper((string) $status)) {
        'ACTIVE', 'POSTED', 'ANGGOTA_PENUH' => 'bg-emerald-100 text-emerald-900',
        'INACTIVE', 'CLOSED', 'REVERSED', 'REJECTED' => 'bg-slate-200 text-slate-800',
        'PENDING', 'CALON_ANGGOTA', 'SUBMITTED' => 'bg-amber-100 text-amber-900',
        default => 'bg-slate-100 text-slate-700',
    };
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex rounded-sm px-1.5 py-0.5 text-[11px] font-medium '.$classes]) }}>{{ $text }}</span>
