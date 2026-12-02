<div class="max-w-2xl space-y-6">
    <x-ui.page-header
        eyebrow="Akuntansi"
        title="Distribusi SHU"
        subtitle="Bagikan Sisa Hasil Usaha akhir tahun sesuai proporsi parameter syariah."
        :breadcrumbs="[['label' => 'Akuntansi'], ['label' => 'Closing & SHU']]"
    />

    @if ($message)
        <div role="status" class="rounded-md border border-success/25 bg-success/10 px-4 py-3 text-sm text-success">
            {{ $message }}
        </div>
    @endif

    <x-ui.card title="Form distribusi" subtitle="Pastikan tanggal tutup tahun dan total SHU sudah final.">
        <form wire:submit="distribute" class="space-y-4">
            <x-ui.form-field
                label="Tanggal tutup tahun"
                for="shu-year-end"
                :error="$errors->first('yearEndDate')"
                helper="Tanggal buku terakhir pada tahun yang ditutup."
                required
            >
                <input
                    id="shu-year-end"
                    type="date"
                    wire:model="yearEndDate"
                    aria-required="true"
                    aria-invalid="{{ $errors->has('yearEndDate') ? 'true' : 'false' }}"
                    @if ($errors->has('yearEndDate')) aria-describedby="shu-year-end-error" @endif
                    class="w-full rounded-md border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:border-accent"
                />
            </x-ui.form-field>

            <x-ui.form-field
                label="Total SHU"
                for="shu-total"
                :error="$errors->first('totalShu')"
                helper="Rupiah dengan titik desimal, contoh: 75000000.00"
                required
            >
                <input
                    id="shu-total"
                    type="text"
                    inputmode="decimal"
                    wire:model="totalShu"
                    aria-required="true"
                    aria-invalid="{{ $errors->has('totalShu') ? 'true' : 'false' }}"
                    @if ($errors->has('totalShu')) aria-describedby="shu-total-error" @endif
                    class="w-full rounded-md border border-hairline bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-accent"
                />
            </x-ui.form-field>

            <x-ui.form-field
                label="ID approver (checker)"
                for="shu-approver"
                :error="$errors->first('approverId')"
                helper="Harus berbeda dari pembuat distribusi (maker-checker)."
                required
            >
                <input
                    id="shu-approver"
                    type="text"
                    inputmode="numeric"
                    wire:model="approverId"
                    aria-required="true"
                    aria-invalid="{{ $errors->has('approverId') ? 'true' : 'false' }}"
                    @if ($errors->has('approverId')) aria-describedby="shu-approver-error" @endif
                    class="w-full rounded-md border border-hairline bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-accent"
                />
            </x-ui.form-field>

            <div class="border-t border-hairline pt-4">
                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="distribute">
                    <span wire:loading.remove wire:target="distribute">Distribusikan SHU</span>
                    <span wire:loading wire:target="distribute">Memproses…</span>
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>

    <p class="text-xs text-ink-soft">
        Distribusi memposting jurnal penutup dan tidak dapat diubah setelah diposting;
        koreksi dilakukan melalui jurnal pembalik dengan persetujuan checker.
    </p>
</div>
