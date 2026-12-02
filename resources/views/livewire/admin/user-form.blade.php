<div>
    @if ($isOpen)
        <x-ui.modal :title="$userId ? 'Ubah User' : 'Tambah User'" wire:model="isOpen" maxWidth="max-w-4xl">
            <form wire:submit="save" class="space-y-5">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.form-field label="Nama" for="user-name" :error="$errors->first('name')" required>
                        <input id="user-name" type="text" wire:model="name" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-ink focus:border-accent" />
                    </x-ui.form-field>

                    <x-ui.form-field label="Email" for="user-email" :error="$errors->first('email')" required>
                        <input id="user-email" type="email" wire:model="email" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-ink focus:border-accent" />
                    </x-ui.form-field>
                </div>

                <x-ui.form-field label="Password" for="user-password" :error="$errors->first('password')" :required="$userId === null" helper="{{ $userId ? 'Kosongkan jika tidak ingin mengubah password.' : 'Minimal 8 karakter.' }}">
                    <input id="user-password" type="password" wire:model="password" autocomplete="new-password" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-ink focus:border-accent" />
                </x-ui.form-field>

                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-ink">Penugasan Role per Cabang</p>
                        <button type="button" wire:click="addAssignment" class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                            + Tambah Penugasan
                        </button>
                    </div>

                    @error('assignments')
                        <p class="text-xs text-rose-600">{{ $message }}</p>
                    @enderror

                    @if (empty($assignments))
                        <p class="text-xs text-slate-500">Belum ada penugasan role. Tambahkan minimal satu penugasan agar user dapat mengakses cabang.</p>
                    @else
                        <div class="space-y-3">
                            @foreach ($assignments as $index => $assignment)
                                <div class="rounded-md border border-slate-200 p-3" wire:key="assignment-{{ $index }}">
                                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                                        <x-ui.form-field label="Cabang" for="assignment-{{ $index }}-branch" :error="$errors->first('assignments.'.$index.'.branch_id')" required>
                                            <select id="assignment-{{ $index }}-branch" wire:model="assignments.{{ $index }}.branch_id" class="w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm text-ink focus:border-accent">
                                                <option value="">-- Pilih --</option>
                                                @foreach ($this->branches as $branch)
                                                    <option value="{{ $branch->id }}">{{ $branch->code }} — {{ $branch->name }}</option>
                                                @endforeach
                                            </select>
                                        </x-ui.form-field>

                                        <x-ui.form-field label="Role" for="assignment-{{ $index }}-role" :error="$errors->first('assignments.'.$index.'.role_id')" required>
                                            <select id="assignment-{{ $index }}-role" wire:model="assignments.{{ $index }}.role_id" class="w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm text-ink focus:border-accent">
                                                <option value="">-- Pilih --</option>
                                                @foreach ($this->roles as $role)
                                                    <option value="{{ $role->id }}">{{ $role->code }}</option>
                                                @endforeach
                                            </select>
                                        </x-ui.form-field>

                                        <x-ui.form-field label="Berlaku Dari" for="assignment-{{ $index }}-from" :error="$errors->first('assignments.'.$index.'.valid_from')" required>
                                            <input id="assignment-{{ $index }}-from" type="date" wire:model="assignments.{{ $index }}.valid_from" class="w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm text-ink focus:border-accent" />
                                        </x-ui.form-field>

                                        <x-ui.form-field label="Berlaku Sampai" for="assignment-{{ $index }}-until" :error="$errors->first('assignments.'.$index.'.valid_until')">
                                            <input id="assignment-{{ $index }}-until" type="date" wire:model="assignments.{{ $index }}.valid_until" class="w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm text-ink focus:border-accent" />
                                        </x-ui.form-field>

                                        <div class="flex items-end justify-between gap-2">
                                            <label class="flex items-center gap-2 pb-2 text-xs text-slate-700">
                                                <input type="checkbox" wire:model="assignments.{{ $index }}.is_default" class="rounded border-slate-300 text-accent focus:ring-accent">
                                                Default
                                            </label>
                                            <button
                                                type="button"
                                                x-data
                                                x-on:click="window.kopsyaConfirm({
                                                    title: 'Hapus penugasan ini?',
                                                    text: 'Baris penugasan role akan dikeluarkan dari formulir. Perubahan baru tersimpan setelah Anda menekan Simpan.',
                                                    confirmText: 'Ya, hapus baris',
                                                    tone: 'warning',
                                                }).then((ok) => ok && $wire.removeAssignment({{ $index }}))"
                                                class="mb-1 rounded border border-red-300 px-2 py-1 text-xs font-medium text-red-700 hover:bg-red-50"
                                            >Hapus</button>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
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
