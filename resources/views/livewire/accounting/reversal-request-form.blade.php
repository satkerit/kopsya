<div class="space-y-6">
    <x-ui.page-header
        eyebrow="Akuntansi"
        title="Pengajuan Reversal Jurnal"
        subtitle="Reversal membuat jurnal lawan baru; baris jurnal asli tidak diubah."
        :breadcrumbs="[['label' => 'Akuntansi'], ['label' => 'Jurnal Umum', 'url' => route('accounting.journals')], ['label' => 'Reversal']]"
    />

    @php $h = $this->header; @endphp

    @if (! $h)
        <div role="alert" class="rounded-md border border-warning/25 bg-warning/10 px-4 py-3 text-sm text-warning">
            Jurnal tidak ditemukan.
        </div>
    @elseif ($h->is_reversed)
        <div role="status" class="rounded-md border border-warning/25 bg-warning/10 px-4 py-3 text-sm text-warning">
            Jurnal ini sudah dibalik.
        </div>
    @else
        <div class="rounded-lg border border-hairline bg-surface p-5 text-sm">
            <dl class="grid gap-3 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-ink-soft">Nomor Jurnal</dt>
                    <dd class="mt-1 font-mono text-ink">{{ $h->journal_number }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-ink-soft">Tanggal Transaksi</dt>
                    <dd class="mt-1 text-ink"><x-ui.date :value="$h->transaction_date" /></dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-ink-soft">Deskripsi</dt>
                    <dd class="mt-1 text-ink">{{ $h->description }}</dd>
                </div>
            </dl>
        </div>

        <form wire:submit="{{ $confirming ? 'submit' : 'askConfirmation' }}" class="space-y-5 rounded-lg border border-hairline bg-surface p-5">
            <x-ui.form-field label="Alasan Reversal (Min. 10 Karakter)" for="reversal-reason" :error="$errors->first('reason')" required>
                <textarea
                    id="reversal-reason"
                    wire:model="reason"
                    rows="3"
                    aria-required="true"
                    aria-invalid="{{ $errors->has('reason') ? 'true' : 'false' }}"
                    @if ($errors->has('reason')) aria-describedby="reversal-reason-error" @endif
                    @disabled($confirming)
                    class="w-full rounded-md border border-hairline px-3 py-2 text-sm text-ink focus:border-accent disabled:bg-ivory"
                ></textarea>
            </x-ui.form-field>

            <x-ui.form-field label="Pilih Approver (Maker-Checker)" for="reversal-approver" :error="$errors->first('approverId')" required>
                <select
                    id="reversal-approver"
                    wire:model="approverId"
                    aria-required="true"
                    aria-invalid="{{ $errors->has('approverId') ? 'true' : 'false' }}"
                    @if ($errors->has('approverId')) aria-describedby="reversal-approver-error" @endif
                    @disabled($confirming)
                    class="w-full rounded-md border border-hairline px-3 py-2 text-sm text-ink focus:border-accent disabled:bg-ivory"
                >
                    <option value="">-- Pilih Approver --</option>
                    @foreach ($this->approvers as $u)
                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                    @endforeach
                </select>
            </x-ui.form-field>

            @if ($confirming)
                <div class="rounded-md border border-warning/25 bg-warning/10 p-4">
                    <p class="text-sm font-medium text-warning">
                        Konfirmasi pengajuan reversal: Jurnal pembalik akan langsung dibukukan dengan persetujuan approver terpilih. Lanjutkan?
                    </p>
                    <div class="mt-3 flex items-center gap-3">
                        <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="submit">
                            <span wire:loading.remove wire:target="submit">Ya, Posting Reversal</span>
                            <span wire:loading wire:target="submit">Memproses…</span>
                        </x-ui.button>
                        <x-ui.button type="button" variant="secondary" wire:click="cancelConfirmation">
                            Batal
                        </x-ui.button>
                    </div>
                </div>
            @else
                <div class="flex items-center gap-3 border-t border-hairline pt-4">
                    <x-ui.button type="submit">Ajukan Reversal</x-ui.button>
                    <x-ui.button :href="route('accounting.journals')" variant="secondary">Kembali</x-ui.button>
                </div>
            @endif
        </form>
    @endif
</div>
