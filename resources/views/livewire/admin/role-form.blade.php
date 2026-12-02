<div>
    @if ($isOpen)
        <x-ui.modal :title="$roleId ? 'Ubah Role' : 'Tambah Role'" wire:model="isOpen" maxWidth="max-w-3xl">
            <form wire:submit="save" class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.form-field label="Kode Role" for="role-code" :error="$errors->first('code')" required>
                        <input
                            id="role-code"
                            type="text"
                            wire:model="code"
                            maxlength="50"
                            @disabled($isSystemLocked)
                            class="w-full rounded-md border border-slate-300 px-3 py-2 font-mono text-sm text-ink focus:border-accent disabled:bg-slate-100"
                            placeholder="CONTOH_ROLE"
                        />
                    </x-ui.form-field>

                    <x-ui.form-field label="Nama Role" for="role-name" :error="$errors->first('name')" required>
                        <input
                            id="role-name"
                            type="text"
                            wire:model="name"
                            maxlength="100"
                            class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-ink focus:border-accent"
                        />
                    </x-ui.form-field>
                </div>

                <x-ui.form-field label="Batas Approval" for="role-max-approval" :error="$errors->first('maxApprovalLimit')" required>
                    <input
                        id="role-max-approval"
                        type="text"
                        inputmode="decimal"
                        wire:model="maxApprovalLimit"
                        class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm tabular-nums text-ink focus:border-accent"
                        placeholder="0.00"
                    />
                </x-ui.form-field>

                <div class="space-y-3">
                    <p class="text-sm font-medium text-ink">Permission</p>
                    @error('selectedPermissions')
                        <p class="text-xs text-rose-600">{{ $message }}</p>
                    @enderror

                    <div class="max-h-80 space-y-4 overflow-y-auto rounded-md border border-slate-200 p-3">
                        @foreach ($this->permissionGroups as $module => $permissions)
                            <div>
                                <p class="mb-2 text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">{{ $module }}</p>
                                <div class="grid gap-2 sm:grid-cols-2">
                                    @foreach ($permissions as $permission)
                                        <label class="flex items-start gap-2 text-sm text-slate-700">
                                            <input
                                                type="checkbox"
                                                value="{{ $permission->id }}"
                                                wire:model="selectedPermissions"
                                                class="mt-0.5 rounded border-slate-300 text-accent focus:ring-accent"
                                            >
                                            <span>
                                                <span class="block font-mono text-xs text-slate-500">{{ $permission->code }}</span>
                                                <span>{{ $permission->name }}</span>
                                                @if ($permission->is_critical)
                                                    <span class="ml-1 text-xs font-medium text-amber-700">(kritis)</span>
                                                @endif
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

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
