@php
    $dashboard = \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : url('/');
    $login = \Illuminate\Support\Facades\Route::has('login') ? route('login') : $dashboard;
@endphp

<x-errors.page
    code="419"
    tone="warning"
    eyebrow="Sesi kedaluwarsa"
    title="Sesi Anda berakhir sebelum halaman selesai diproses."
    description="Demi keamanan transaksi keuangan, sesi ditutup otomatis setelah periode tidak aktif. Tidak ada perubahan yang tersimpan dari tindakan terakhir Anda — masuk kembali lalu ulangi langkah tersebut."
>
    <x-slot:icon>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M7 3.5h10M7 20.5h10" />
            <path d="M8 3.5c0 4 4 4.5 4 8.5s-4 4.5-4 8.5M16 3.5c0 4-4 4.5-4 8.5s4 4.5 4 8.5" />
            <path d="M10.2 17.5c.7.4 1.2.6 1.8.6s1.1-.2 1.8-.6" />
        </svg>
    </x-slot:icon>

    <x-slot:actions>
        <a href="{{ $login }}" class="btn btn-primary">
            Masuk kembali
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14M13 6l6 6-6 6" />
            </svg>
        </a>
        <button type="button" class="btn btn-ghost" onclick="location.reload()">
            Muat ulang halaman
        </button>
    </x-slot:actions>

    <x-slot:notes>
        <li>Simpan catatan transaksi sebelum meninggalkan perangkat dalam waktu lama.</li>
        <li>Jangan membuka formulir yang sama di beberapa tab — tab lama akan kehilangan token keamanan.</li>
        <li>Bila ini terjadi berulang, minta administrator memeriksa durasi sesi idle.</li>
    </x-slot:notes>
</x-errors.page>
