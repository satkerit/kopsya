@props([
    'title',
    'description' => null,
    'maxWidth' => 'max-w-lg',
    'closeEvent' => null,
])

@php
    $titleId = 'modal-title-'.substr(md5($title.($closeEvent ?? '').uniqid('', true)), 0, 8);
    $descriptionId = $description ? $titleId.'-description' : null;
@endphp

{{--
    Dialog aksesibel:
    - fokus awal masuk ke kontrol pertama (atau panel),
    - Tab/Shift+Tab berputar di dalam dialog (focus trap),
    - Esc menutup lewat `closeEvent` (bila ada),
    - fokus dikembalikan ke elemen pemicu saat dialog dilepas dari DOM.
--}}
<div
    x-data="{
        previouslyFocused: null,
        init() {
            this.previouslyFocused = document.activeElement;
            document.body.style.overflow = 'hidden';
            this.$nextTick(() => this.focusFirst());
        },
        destroy() {
            document.body.style.overflow = '';
            if (this.previouslyFocused instanceof HTMLElement) {
                this.previouslyFocused.focus();
            }
        },
        focusables() {
            const selector = 'a[href], button:not([disabled]), input:not([disabled]):not([type=hidden]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex=\'-1\'])';

            return Array.from(this.$root.querySelectorAll(selector)).filter((el) => el.offsetParent !== null);
        },
        focusFirst() {
            // Utamakan kontrol isian agar pengguna langsung bisa mengetik,
            // bukan tombol Tutup yang kebetulan berada paling awal di DOM.
            const field = this.$root.querySelector('input:not([disabled]):not([type=hidden]), select:not([disabled]), textarea:not([disabled])');
            (field ?? this.focusables()[0] ?? this.$refs.panel).focus();
        },
        trapTab(event) {
            if (event.key !== 'Tab') {
                return;
            }

            const items = this.focusables();

            if (items.length === 0) {
                event.preventDefault();
                this.$refs.panel.focus();

                return;
            }

            const first = items[0];
            const last = items[items.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (! event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },
    }"
    x-on:keydown="trapTab($event)"
    @if ($closeEvent)
        x-on:keydown.escape.window="$wire.{{ $closeEvent }}()"
    @endif
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $titleId }}"
    @if ($descriptionId)
        aria-describedby="{{ $descriptionId }}"
    @endif
    {{ $attributes->merge(['class' => 'fixed inset-0 z-50 flex items-center justify-center p-4']) }}
>
    <div
        class="absolute inset-0 bg-ink/40"
        @if ($closeEvent)
            x-on:click="$wire.{{ $closeEvent }}()"
        @endif
        aria-hidden="true"
    ></div>

    <div
        x-ref="panel"
        tabindex="-1"
        class="modal-panel relative w-full {{ $maxWidth }} overflow-hidden rounded-lg border border-hairline bg-surface shadow-lg"
    >
        <div class="flex items-start justify-between gap-3 border-b border-hairline px-5 py-3.5">
            <div class="min-w-0">
                <h2 id="{{ $titleId }}" class="text-base font-semibold text-ink">{{ $title }}</h2>

                @if ($description)
                    <p id="{{ $descriptionId }}" class="mt-0.5 text-xs text-ink-soft">{{ $description }}</p>
                @endif
            </div>

            @if ($closeEvent)
                <button
                    type="button"
                    wire:click="{{ $closeEvent }}"
                    class="shrink-0 rounded-md px-2 py-1 text-xs font-medium text-ink-soft hover:bg-ivory hover:text-ink"
                    aria-label="Tutup dialog"
                >
                    Tutup
                </button>
            @endif
        </div>

        <div class="max-h-[70vh] overflow-y-auto px-5 py-4">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="flex items-center justify-end gap-2 border-t border-hairline bg-ivory/70 px-5 py-3">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
