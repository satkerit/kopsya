<div>
    @if ($parameterId !== null)
        <x-ui.modal title="Ajukan Perubahan Parameter" closeEvent="close" maxWidth="max-w-xl">
            @php $parameter = $this->parameter; @endphp

            <div class="mb-4 rounded-md border border-hairline bg-ivory/70 px-3 py-2.5 text-xs">
                <p class="font-medium text-ink">
                    <code class="font-mono">{{ $parameter?->param_key }}</code> — {{ $parameter?->label }}
                </p>
                @if ($parameter?->description)
                    <p class="mt-0.5 text-ink-soft">{{ $parameter->description }}</p>
                @endif
                <p class="mt-1 text-ink-soft">
                    Nilai aktif: <span class="tabular-nums font-semibold text-ink">{{ $parameter?->current_value }}</span>
                </p>
            </div>

            <div class="space-y-4">
                <x-ui.form-field label="Nilai baru" for="value" :error="$errors->first('value')" required>
                    @switch($parameter?->data_type?->value)
                        @case('BOOLEAN')
                            <select
                                id="value"
                                aria-required="true"
                                aria-invalid="{{ $errors->has('value') ? 'true' : 'false' }}"
                                @if ($errors->has('value')) aria-describedby="value-error" @endif
                                wire:model="value"
                                class="w-full rounded-md border border-hairline bg-surface px-3 py-1.5 text-sm text-ink focus:border-accent"
                            >
                                <option value="true">true (Ya / Aktif)</option>
                                <option value="false">false (Tidak / Nonaktif)</option>
                            </select>
                            @break

                        @case('COA_ID')
                            <select
                                id="value"
                                aria-required="true"
                                aria-invalid="{{ $errors->has('value') ? 'true' : 'false' }}"
                                @if ($errors->has('value')) aria-describedby="value-error" @endif
                                wire:model="value"
                                class="w-full rounded-md border border-hairline bg-surface px-3 py-1.5 text-sm text-ink focus:border-accent"
                            >
                                <option value="">— Pilih akun —</option>
                                @foreach ($this->coaAccounts as $coa)
                                    <option value="{{ $coa->id }}" @selected((string) $value === (string) $coa->id)>
                                        {{ $coa->code }} — {{ $coa->name }}
                                    </option>
                                @endforeach
                            </select>
                            @break

                        @case('DECIMAL')
                            <input
                                type="text"
                                id="value"
                                aria-required="true"
                                aria-invalid="{{ $errors->has('value') ? 'true' : 'false' }}"
                                @if ($errors->has('value')) aria-describedby="value-error" @endif
                                wire:model="value"
                                inputmode="decimal"
                                placeholder="Contoh: 25.00"
                                pattern="-?\d+(\.\d{1,2})?"
                                class="w-full rounded-md border border-hairline bg-surface px-3 py-1.5 text-sm tabular-nums text-ink placeholder-ink-soft/50 focus:border-accent"
                            >
                            @break

                        @case('INTEGER')
                            <input
                                type="text"
                                id="value"
                                aria-required="true"
                                aria-invalid="{{ $errors->has('value') ? 'true' : 'false' }}"
                                @if ($errors->has('value')) aria-describedby="value-error" @endif
                                wire:model="value"
                                inputmode="numeric"
                                placeholder="Contoh: 30"
                                pattern="-?\d+"
                                class="w-full rounded-md border border-hairline bg-surface px-3 py-1.5 text-sm tabular-nums text-ink placeholder-ink-soft/50 focus:border-accent"
                            >
                            @break

                        @case('JSON')
                            <textarea
                                id="value"
                                aria-required="true"
                                aria-invalid="{{ $errors->has('value') ? 'true' : 'false' }}"
                                @if ($errors->has('value')) aria-describedby="value-error" @endif
                                wire:model="value"
                                rows="4"
                                placeholder='{"kunci": "nilai"}'
                                class="w-full rounded-md border border-hairline bg-surface px-3 py-1.5 font-mono text-xs text-ink placeholder-ink-soft/50 focus:border-accent"
                            ></textarea>
                            @break

                        @default
                            <input
                                type="text"
                                id="value"
                                aria-required="true"
                                aria-invalid="{{ $errors->has('value') ? 'true' : 'false' }}"
                                @if ($errors->has('value')) aria-describedby="value-error" @endif
                                wire:model="value"
                                class="w-full rounded-md border border-hairline bg-surface px-3 py-1.5 text-sm text-ink placeholder-ink-soft/50 focus:border-accent"
                            >
                    @endswitch
                </x-ui.form-field>

                @if ($parameter?->is_branch_overridable)
                    <label class="flex items-center gap-2 text-xs text-ink-soft">
                        <input
                            type="checkbox"
                            wire:model="forBranch"
                            class="h-4 w-4 rounded-sm border-hairline text-accent focus:ring-accent"
                        >
                        Terapkan hanya untuk cabang aktif saya (bukan global)
                    </label>
                @endif

                <x-ui.form-field
                    label="Alasan perubahan"
                    for="reason"
                    :error="$errors->first('reason')"
                    helper="Jelaskan dasar perubahan; tersimpan di audit trail."
                    required
                >
                    <textarea
                        id="reason"
                        wire:model="reason"
                        rows="3"
                        maxlength="500"
                        aria-required="true"
                        aria-invalid="{{ $errors->has('reason') ? 'true' : 'false' }}"
                        @if ($errors->has('reason')) aria-describedby="reason-error" @endif
                        placeholder="Contoh: penyesuaian nisbah berdasarkan rapat syariah."
                        class="w-full rounded-md border border-hairline bg-surface px-3 py-1.5 text-sm text-ink placeholder-ink-soft/50 focus:border-accent"
                    ></textarea>
                </x-ui.form-field>
            </div>

            <x-slot:footer>
                <x-ui.button type="button" variant="secondary" size="sm" wire:click="close">Batal</x-ui.button>
                <x-ui.button type="button" size="sm" wire:click="save" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="save">Ajukan perubahan</span>
                    <span wire:loading wire:target="save">Mengajukan…</span>
                </x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    @endif
</div>
