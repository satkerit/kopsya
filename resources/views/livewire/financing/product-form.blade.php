<div>
    @if ($isOpen)
        <x-ui.modal :title="$productId ? 'Ubah Produk Pembiayaan' : 'Tambah Produk Pembiayaan'" wire:model="isOpen">
            <form wire:submit="save" class="space-y-4">
                <x-ui.form-field label="Kode Produk" for="financing-product-code" :error="$errors->first('code')" required>
                    <input id="financing-product-code" type="text" wire:model="code" maxlength="20" class="w-full rounded-md border border-slate-300 px-3 py-2 font-mono text-sm text-ink focus:border-accent" />
                </x-ui.form-field>

                <x-ui.form-field label="Nama Produk" for="financing-product-name" :error="$errors->first('name')" required>
                    <input id="financing-product-name" type="text" wire:model="name" maxlength="100" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-ink focus:border-accent" />
                </x-ui.form-field>

                <x-ui.form-field label="Jenis Akad" for="financing-product-akad" :error="$errors->first('akadType')" required>
                    <select id="financing-product-akad" wire:model="akadType" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-ink focus:border-accent">
                        @foreach ($this->akadOptions as $opt)
                            <option value="{{ $opt['value'] }}">{{ $opt['label'] }}</option>
                        @endforeach
                    </select>
                </x-ui.form-field>

                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" wire:model="isActive" class="rounded border-slate-300 text-accent focus:ring-accent">
                    Produk aktif
                </label>

                <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
                    <button type="button" wire:click="close" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" wire:loading.attr="disabled" class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white hover:bg-accent-hover disabled:opacity-50">
                        <span wire:loading.remove wire:target="save">Simpan</span>
                        <span wire:loading wire:target="save">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </x-ui.modal>
    @endif
</div>
