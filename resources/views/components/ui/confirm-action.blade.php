@props([
    'title',
    'message',
    'confirmMethod',
    'cancelMethod',
    'confirmLabel' => 'Ya, Lanjutkan',
    'variant' => 'primary',
])

@php
    $btnClass = $variant === 'danger'
        ? 'bg-danger text-white hover:bg-danger/90'
        : 'bg-accent text-white hover:bg-accent-hover';
@endphp

<x-ui.modal :title="$title" :closeEvent="$cancelMethod" maxWidth="max-w-md">
    <p class="text-sm text-ink-soft">{{ $message }}</p>

    @isset($extra)
        <div class="mt-3">
            {{ $extra }}
        </div>
    @endisset

    <x-slot:footer>
        <button
            type="button"
            wire:click="{{ $cancelMethod }}"
            class="rounded-md border border-hairline bg-surface px-3 py-1.5 text-xs font-medium text-ink hover:bg-ivory"
        >
            Batal
        </button>
        <button
            type="button"
            wire:click="{{ $confirmMethod }}"
            wire:loading.attr="disabled"
            class="rounded-md px-3 py-1.5 text-xs font-medium {{ $btnClass }}"
        >
            {{ $confirmLabel }}
        </button>
    </x-slot:footer>
</x-ui.modal>
