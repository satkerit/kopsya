@php
    $dashboard = \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : url('/');
@endphp

<x-errors.page
    code="505"
    tone="danger"
    eyebrow="Protokol tidak didukung"
    title="Peramban dan server tidak menyepakati versi protokol."
    description="Permintaan dikirim dengan versi protokol HTTP yang tidak dilayani server ini. Muat ulang halaman melalui peramban yang diperbarui, atau hubungi administrator bila masalah berlanjut."
>
    <x-slot:icon>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3.5" y="4.5" width="17" height="6" rx="1.6" />
            <rect x="3.5" y="13.5" width="17" height="6" rx="1.6" />
            <path d="M7 7.5h.01M7 16.5h.01M11 7.5h5M11 16.5h5" />
        </svg>
    </x-slot:icon>

    <x-slot:actions>
        <button type="button" class="btn btn-primary" onclick="location.reload()">
            Muat ulang
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M20 11a8 8 0 1 0-2.3 6.3" />
                <path d="M20 5v6h-6" />
            </svg>
        </button>
        <a href="{{ $dashboard }}" class="btn btn-ghost">Ke dashboard</a>
    </x-slot:actions>

    <x-slot:notes>
        <li>Perbarui peramban ke versi terbaru sebelum mencoba lagi.</li>
        <li>Bila memakai proxy atau VPN kantor, pastikan tidak mengubah versi protokol permintaan.</li>
    </x-slot:notes>
</x-errors.page>
