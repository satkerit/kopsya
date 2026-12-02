<div>
    @if ($isOpen)
        <x-ui.modal title="Pembukaan Rekening Simpanan" wire:model="isOpen">
            <form wire:submit="save" class="space-y-4">
                <x-ui.form-field label="Anggota" for="sa-member" :error="$errors->first('memberId')" required>
                    <select id="sa-member" wire:model="memberId" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Pilih anggota...</option>
                        @foreach ($this->members as $member)
                            <option value="{{ $member->id }}">{{ $member->cif }} — {{ $member->name }}</option>
                        @endforeach
                    </select>
                </x-ui.form-field>

                <x-ui.form-field label="Produk Simpanan" for="sa-product" :error="$errors->first('savingProductId')" required>
                    <select id="sa-product" wire:model="savingProductId" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Pilih produk...</option>
                        @foreach ($this->products as $product)
                            <option value="{{ $product->id }}">{{ $product->code }} — {{ $product->name }} ({{ $product->akad_type->value }})</option>
                        @endforeach
                    </select>
                </x-ui.form-field>

                <x-ui.form-field label="Setoran Awal" for="sa-initial" :error="$errors->first('initialDeposit')" required>
                    <input id="sa-initial" type="text" inputmode="decimal" wire:model="initialDeposit" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm tabular-nums" />
                </x-ui.form-field>

                <label class="flex items-center gap-2 text-sm text-ink">
                    <input type="checkbox" wire:model.live="isDeposito"> Simpanan Berjangka / Deposito (terbitkan bilyet)
                </label>

                @if ($isDeposito)
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.form-field label="Jangka Waktu (bulan)" for="sa-term" :error="$errors->first('termMonths')" required>
                            <input id="sa-term" type="number" min="1" max="60" wire:model="termMonths" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                        </x-ui.form-field>
                        <x-ui.form-field label="Mode ARO" for="sa-aro" :error="$errors->first('aroMode')" required>
                            <select id="sa-aro" wire:model="aroMode" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                                <option value="NON_ARO">Non ARO</option>
                                <option value="ARO_POKOK">ARO Pokok</option>
                                <option value="ARO_POKOK_BUNGA">ARO Pokok + Bagi Hasil</option>
                            </select>
                        </x-ui.form-field>
                    </div>
                    <p class="text-xs text-slate-500">Nomor bilyet akan dibuat otomatis saat rekening deposito disimpan.</p>
                @endif

                <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
                    <button type="button" wire:click="close" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" wire:loading.attr="disabled" class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white hover:bg-accent-hover disabled:opacity-50">
                        <span wire:loading.remove wire:target="save">Simpan & Buka Rekening</span>
                        <span wire:loading wire:target="save">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </x-ui.modal>
    @endif
</div>