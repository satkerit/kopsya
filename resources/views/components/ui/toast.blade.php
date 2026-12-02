{{--
    Umpan balik hasil aksi. Kirim dari komponen Livewire dengan:
      $this->dispatch('toast', message: 'Transaksi berhasil disimpan.', variant: 'success');
    varian: success | danger | info (default info).
--}}
<div
    x-data="{
        toasts: [],
        counter: 0,
        push(detail) {
            if (! detail) {
                return;
            }

            const item = {
                id: ++this.counter,
                message: detail.message ?? String(detail),
                variant: detail.variant ?? 'info',
            };

            this.toasts.push(item);
            setTimeout(() => this.dismiss(item.id), detail.timeout ?? 5000);
        },
        dismiss(id) {
            this.toasts = this.toasts.filter((toast) => toast.id !== id);
        },
    }"
    x-on:toast.window="push($event.detail)"
    class="pointer-events-none fixed inset-x-4 bottom-4 z-50 flex flex-col items-end gap-2 sm:left-auto sm:right-6 print:hidden"
    aria-live="polite"
    aria-atomic="false"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-lg border bg-surface px-4 py-3 shadow-lg"
            :class="{
                'border-success/30': toast.variant === 'success',
                'border-danger/30': toast.variant === 'danger',
                'border-hairline': toast.variant !== 'success' && toast.variant !== 'danger',
            }"
            role="status"
        >
            <span
                class="mt-1 h-2 w-2 shrink-0 rounded-full"
                :class="{
                    'bg-success': toast.variant === 'success',
                    'bg-danger': toast.variant === 'danger',
                    'bg-accent': toast.variant !== 'success' && toast.variant !== 'danger',
                }"
                aria-hidden="true"
            ></span>

            <p class="flex-1 text-sm text-ink" x-text="toast.message"></p>

            <button
                type="button"
                class="shrink-0 rounded-sm p-1 text-ink-soft hover:text-ink"
                x-on:click="dismiss(toast.id)"
                aria-label="Tutup notifikasi"
            >
                <x-ui.icon name="close" class="h-4 w-4" />
            </button>
        </div>
    </template>
</div>
