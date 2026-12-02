@php
    $dashboard = \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : url('/');
    $reference = strtoupper(substr(sha1((string) (request()->headers->get('X-Request-Id') ?: request()->fullUrl()).'|500'), 0, 10));
@endphp

<x-errors.page
    code="500"
    tone="danger"
    :reference="$reference"
    eyebrow="Gangguan pada server"
    title="Ada yang tidak selesai diproses di sisi kami."
    description="Permintaan Anda berhenti karena kesalahan internal. Tidak ada jurnal yang diposting setengah jalan — setiap transaksi keuangan dibungkus dalam satu transaksi basis data yang utuh atau dibatalkan seluruhnya."
>
    <x-slot:icon>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 3.5 21 19H3l9-15.5Z" />
            <path d="M12 9.5v4.2" />
            <circle cx="12" cy="16.6" r=".9" fill="currentColor" stroke="none" />
        </svg>
    </x-slot:icon>

    <x-slot:actions>
        <button type="button" class="btn btn-primary" onclick="location.reload()">
            Coba lagi
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M20 11a8 8 0 1 0-2.3 6.3" />
                <path d="M20 5v6h-6" />
            </svg>
        </button>
        <a href="{{ $dashboard }}" class="btn btn-ghost">Ke dashboard</a>
    </x-slot:actions>

    <x-slot:notes>
        <li>Periksa Buku Besar atau riwayat transaksi sebelum mengulang aksi yang sama.</li>
        <li>Sertakan kode referensi di bawah saat melapor agar tim teknis dapat menelusuri log.</li>
        <li>Bila gangguan berlanjut, administrator dapat memeriksa berkas log aplikasi.</li>
    </x-slot:notes>
</x-errors.page>
