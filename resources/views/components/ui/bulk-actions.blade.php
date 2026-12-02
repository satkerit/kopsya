@props([
    'count' => 0,
    'label' => 'data',
    'hasStatus' => false,
    'deletable' => true,
    'activeLabel' => 'Aktifkan',
    'inactiveLabel' => 'Nonaktifkan',
])

@if ($count > 0)
    <div
        class="bulk-bar sticky bottom-4 z-30 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-accent/25 bg-surface/95 px-4 py-3 shadow-[0_18px_40px_-24px_rgb(11_31_26_/_0.45)] backdrop-blur"
        role="region"
        aria-label="Aksi massal"
        aria-live="polite"
    >
        <div class="flex min-w-0 items-center gap-3">
            <span class="inline-flex h-7 min-w-7 items-center justify-center rounded-full bg-accent px-2 text-xs font-semibold tabular-nums text-white">
                {{ $count }}
            </span>
            <p class="truncate text-sm text-ink">
                {{ $label }} dipilih
                <span class="hidden text-ink-soft sm:inline">— tindakan berlaku untuk semua yang ditandai.</span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($hasStatus)
                <x-ui.confirm-button
                    action="bulkSetStatus(true)"
                    :title="$activeLabel.' '.$label.' terpilih?'"
                    :text="$count.' '.$label.' akan diubah menjadi aktif.'"
                    confirm-text="Ya, aktifkan"
                    tone="success"
                    icon="question"
                >{{ $activeLabel }}</x-ui.confirm-button>

                <x-ui.confirm-button
                    action="bulkSetStatus(false)"
                    :title="$inactiveLabel.' '.$label.' terpilih?'"
                    :text="$count.' '.$label.' akan diubah menjadi nonaktif.'"
                    confirm-text="Ya, nonaktifkan"
                    tone="warning"
                    icon="warning"
                >{{ $inactiveLabel }}</x-ui.confirm-button>
            @endif

            @isset($extra)
                {{ $extra }}
            @endisset

            @if ($deletable)
                <x-ui.confirm-button
                    action="bulkDelete"
                    :title="'Hapus '.$count.' '.$label.'?'"
                    :text="'Tindakan ini permanen dan tidak dapat dibatalkan. Data yang masih terhubung tidak akan dihapus.'"
                    confirm-text="Ya, hapus semua"
                    tone="danger"
                    icon="warning"
                    variant="danger"
                >Hapus terpilih</x-ui.confirm-button>
            @endif

            <button
                type="button"
                wire:click="clearSelection"
                class="rounded-md px-2.5 py-1.5 text-xs font-medium text-ink-soft hover:bg-ivory hover:text-ink"
            >
                Bersihkan pilihan
            </button>
        </div>
    </div>
@endif
