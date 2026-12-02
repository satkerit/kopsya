@php
    $dashboard = \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : url('/');
    $retryAfter = max(1, min(300, (int) (request()->header('Retry-After') ?: 30)));
@endphp

<x-errors.page
    code="429"
    tone="warning"
    :retry-after="$retryAfter"
    eyebrow="Terlalu banyak permintaan"
    title="Tarik napas sejenak — sistem menerima terlalu banyak permintaan."
    description="Perlindungan pembatasan laju (rate limit) diaktifkan agar data keuangan tetap konsisten dan adil bagi semua pengguna. Tunggu hitungan mundur selesai, lalu ulangi permintaan Anda."
>
    <x-slot:icon>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M4.5 17.5a8 8 0 1 1 15 0" />
            <path d="m12 13.5 4-4" />
            <circle cx="12" cy="14" r="1.4" />
            <path d="M5.6 13.8h1.6M16.8 13.8h1.6M8.2 8.9l1.1 1.1M15.8 8.9l-1.1 1.1" />
        </svg>
    </x-slot:icon>

    <x-slot:actions>
        <button type="button" class="btn btn-primary" data-retry-button disabled onclick="location.reload()">
            Coba lagi
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M20 11a8 8 0 1 0-2.3 6.3" />
                <path d="M20 5v6h-6" />
            </svg>
        </button>
        <a href="{{ $dashboard }}" class="btn btn-ghost">Ke dashboard</a>
    </x-slot:actions>

    <x-slot:notes>
        <li>Hindari menekan tombol berulang kali; satu permintaan sudah cukup diproses.</li>
        <li>Pembatasan paling ketat berlaku pada percobaan masuk dan aksi transaksi.</li>
        <li>Bila batas ini menghambat operasional cabang, hubungi administrator.</li>
    </x-slot:notes>
</x-errors.page>
