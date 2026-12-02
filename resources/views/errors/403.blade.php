@php
    $dashboard = \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : url('/');
@endphp

<x-errors.page
    code="403"
    tone="danger"
    eyebrow="Akses ditolak"
    title="Wilayah ini berada di luar kewenangan Anda."
    description="Peran Anda pada cabang aktif belum mencakup izin untuk membuka halaman atau menjalankan tindakan ini. Akses diatur per cabang, jadi pastikan cabang aktif dan peran Anda sudah sesuai."
>
    <x-slot:icon>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 3 4.5 6v5.5c0 4.6 3.2 8.1 7.5 9.5 4.3-1.4 7.5-4.9 7.5-9.5V6L12 3Z" />
            <path d="M9.75 11.5h4.5a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-4.5a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1Z" />
            <path d="M10.5 11.5v-1.25a1.5 1.5 0 0 1 3 0v1.25" />
        </svg>
    </x-slot:icon>

    <x-slot:actions>
        <a href="{{ $dashboard }}" class="btn btn-primary">
            Kembali ke dashboard
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14M13 6l6 6-6 6" />
            </svg>
        </a>
        <button type="button" class="btn btn-ghost" onclick="history.length > 1 ? history.back() : location.assign('{{ $dashboard }}')">
            Halaman sebelumnya
        </button>
    </x-slot:actions>

    <x-slot:notes>
        <li>Periksa cabang aktif di pojok kanan atas — izin selalu melekat pada cabang.</li>
        <li>Bila tugas ini memang bagian dari peran Anda, minta administrator menambah izin melalui Manajemen Role.</li>
        <li>Setiap penolakan akses tercatat pada jejak audit sistem.</li>
    </x-slot:notes>
</x-errors.page>
