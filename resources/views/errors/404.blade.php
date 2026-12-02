@php
    $dashboard = \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : url('/');
@endphp

<x-errors.page
    code="404"
    tone="info"
    eyebrow="Halaman tidak ditemukan"
    title="Halaman ini tidak tercatat di buku besar kami."
    description="Tautan yang Anda buka mungkin sudah dipindahkan, diubah namanya, atau tidak pernah ada. Periksa kembali alamatnya, atau kembali ke dashboard untuk melanjutkan pekerjaan."
>
    <x-slot:icon>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="8.5" />
            <path d="m15.5 8.5-2.1 4.9-4.9 2.1 2.1-4.9 4.9-2.1Z" />
            <path d="M12 3.5v1.2M12 19.3v1.2M3.5 12h1.2M19.3 12h1.2" />
        </svg>
    </x-slot:icon>

    <x-slot:actions>
        <a href="{{ $dashboard }}" class="btn btn-primary">
            Ke dashboard
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14M13 6l6 6-6 6" />
            </svg>
        </a>
        <button type="button" class="btn btn-ghost" onclick="history.length > 1 ? history.back() : location.assign('{{ $dashboard }}')">
            Halaman sebelumnya
        </button>
    </x-slot:actions>

    <x-slot:notes>
        <li>Periksa kembali ejaan alamat halaman pada bilah peramban.</li>
        <li>Menu samping selalu memuat halaman yang tersedia untuk peran dan cabang Anda.</li>
    </x-slot:notes>
</x-errors.page>
