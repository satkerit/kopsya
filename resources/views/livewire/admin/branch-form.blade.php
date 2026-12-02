<div>
    @if ($isOpen)
        <x-ui.modal :title="$branchId ? 'Ubah Cabang' : 'Tambah Cabang'" wire:model="isOpen">
            <form wire:submit="save" class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.form-field label="Kode Cabang" for="branch-code" :error="$errors->first('code')" required>
                        <input id="branch-code" type="text" wire:model="code" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-ink focus:border-accent" />
                    </x-ui.form-field>

                    <x-ui.form-field label="Kode Numerik (KKK)" for="branch-numeric-code" :error="$errors->first('branchNumericCode')" required helper="3 digit numerik, dipakai sebagai prefix CIF (KKKNNNNN).">
                        <input id="branch-numeric-code" type="text" maxlength="3" inputmode="numeric" wire:model="branchNumericCode" class="w-full rounded-md border border-slate-300 px-3 py-2 font-mono text-sm text-ink focus:border-accent" />
                    </x-ui.form-field>
                </div>

                <x-ui.form-field label="Nama Cabang" for="branch-name" :error="$errors->first('name')" required>
                    <input id="branch-name" type="text" wire:model="name" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-ink focus:border-accent" />
                </x-ui.form-field>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.form-field label="Tipe Cabang" for="branch-type" :error="$errors->first('branchType')" required>
                        <select id="branch-type" wire:model="branchType" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-ink focus:border-accent">
                            @foreach ($branchTypes as $type)
                                <option value="{{ $type->value }}">{{ $type->value }}</option>
                            @endforeach
                        </select>
                    </x-ui.form-field>

                    <x-ui.form-field label="Induk Cabang" for="branch-parent" :error="$errors->first('parentId')">
                        <select id="branch-parent" wire:model="parentId" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-ink focus:border-accent">
                            <option value="">(Tidak ada / Root)</option>
                            @foreach ($this->parentOptions as $parent)
                                <option value="{{ $parent->id }}">{{ $parent->code }} — {{ $parent->name }}</option>
                            @endforeach
                        </select>
                    </x-ui.form-field>
                </div>

                <label class="flex items-center gap-2 text-sm text-ink">
                    <input type="checkbox" wire:model="isActive" class="rounded border-slate-300 text-accent focus:ring-accent">
                    Cabang aktif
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