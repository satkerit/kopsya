<div>
    @if ($coaAccountId !== null)
        <x-ui.modal title="Ajukan Perubahan Akun COA" closeEvent="close" maxWidth="max-w-xl">
            @php $coaAccount = $this->coaAccount; @endphp

            <div class="mb-4 rounded-md border border-hairline bg-ivory/70 px-3 py-2.5 text-xs">
                <p class="font-medium text-ink">
                    <code class="font-mono">{{ $coaAccount?->code }}</code> — {{ $coaAccount?->name }}
                </p>
                @if ($coaAccount?->description)
                    <p class="mt-0.5 text-ink-soft">{{ $coaAccount->description ?? '' }}</p>
                @endif
                <p class="mt-1 text-ink-soft">
                    Status aktif: <span class="tabular-nums font-semibold text-ink">{{ $coaAccount?->is_header ? 'Header' : 'Detail' }} {{ $coaAccount?->is_rak ? '(RAK)' : '' }}</span>
                </p>
            </div>

            <div class="space-y-4">
                <x-ui.form-field label="Kode akun" for="code" :error="$errors->first('code')">
                    <input
                        type="text"
                        id="code"
                        aria-required="true"
                        aria-invalid="{{ $errors->has('code') ? 'true' : 'false' }}"
                        @if ($errors->has('code')) aria-describedby="code-error" @endif
                        wire:model="code"
                        class="w-full rounded-md border border-hairline bg-surface px-3 py-1.5 text-sm text-ink focus:border-accent"
                    >
                </x-ui.form-field>

                <x-ui.form-field label="Nama akun" for="name" :error="$errors->first('name')">
                    <input
                        type="text"
                        id="name"
                        aria-required="true"
                        aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                        @if ($errors->has('name')) aria-describedby="name-error" @endif
                        wire:model="name"
                        class="w-full rounded-md border border-hairline bg-surface px-3 py-1.5 text-sm text-ink focus:border-accent"
                    >
                </x-ui.form-field>

                <x-ui.form-field label="Kategori" for="category" :error="$errors->first('category')">
                    <select
                        id="category"
                        aria-required="true"
                        aria-invalid="{{ $errors->has('category') ? 'true' : 'false' }}"
                        @if ($errors->has('category')) aria-describedby="category-error" @endif
                        wire:model="category"
                        class="w-full rounded-md border border-hairline bg-surface px-3 py-1.5 text-sm text-ink focus:border-accent"
                    >
                        @foreach ($coaCategories as $c)
                            <option value="{{ $c->value }}" @selected((string) $category === (string) $c->value)>
                                {{ $c->label ?? $c->value }}
                            </option>
                        @endforeach
                    </select>
                </x-ui.form-field>

                <x-ui.form-field label="Saldo normal" for="normalBalance" :error="$errors->first('normalBalance')">
                    <select
                        id="normalBalance"
                        aria-required="true"
                        aria-invalid="{{ $errors->has('normalBalance') ? 'true' : 'false' }}"
                        @if ($errors->has('normalBalance')) aria-describedby="normalBalance-error" @endif
                        wire:model="normalBalance"
                        class="w-full rounded-md border border-hairline bg-surface px-3 py-1.5 text-sm text-ink focus-border-accent"
                    >
                        @foreach ($normalBalances as $n)
                            <option value="{{ $n->value }}" @selected((string) $normalBalance === (string) $n->value)>
                                {{ $n->label ?? $n->value }}
                            </option>
                        @endforeach
                    </select>
                </x-ui.form-field>

                <x-ui.form-field label="Header akun" for="isHeader" :error="$errors->first('isHeader')">
                    <label class="flex items-center gap-2 text-xs text-ink-soft">
                        <input
                            type="checkbox"
                            wire:model="isHeader"
                            class="h-4 w-4 rounded-sm border-hairline text-accent focus:ring-accent"
                        >
                        Header akun (grup postable children)
                    </label>
                </x-ui.form-field>

                <x-ui.form-field label="RAK Antar Kantor" for="isRak" :error="$errors->first('isRak')">
                    <label class="flex items-center gap-2 text-xs text-ink-soft">
                        <input
                            type="checkbox"
                            wire:model="isRak"
                            class="h-4 w-4 rounded-sm border-hairline text-accent focus:ring-accent"
                        >
                        Akun RAK antar kantor (1-80-01-00 / 2-80-01-00)
                    </label>
                </x-ui.form-field>

                <x-ui.form-field label="Alasan perubahan" for="reason" :error="$errors->first('reason')" helper="Jelaskan dasar perubahan; tersimpan di audit trail." required>
                    <textarea
                        id="reason"
                        wire:model="reason"
                        rows="3"
                        maxlength="500"
                        aria-required="true"
                        aria-invalid="{{ $errors->has('reason') ? 'true' : 'false' }}"
                        @if ($errors->has('reason')) aria-describedby="reason-error" @endif
                        placeholder="Contoh: penambahan akun baru untuk transaksi setoran awal"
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
    @else
        <x-ui.modal title="Ajukan Akun COA Baru" closeEvent="close" maxWidth="max-w-xl">
            <div class="space-y-4">
                <x-ui.form-field label="Kode akun" for="code" :error="$errors->first('code')">
                    <input
                        type="text"
                        id="code"
                        aria-required="true"
                        aria-invalid="{{ $errors->has('code') ? 'true' : 'false' }}"
                        @if ($errors->has('code')) aria-describedby="code-error" @endif
                        wire:model="code"
                        class="w-full rounded-md border border-hairline bg-surface px-3 py-1.5 text-sm text-ink focus:border-accent"
                    >
                    <p class="mt-1 text-ink-soft text-sm">Contoh: 1-99-99-99, 2-99-99-99</p>
                </x-ui.form-field>

                <x-ui.form-field label="Nama akun" for="name" :error="$errors->first('name')">
                    <input
                        type="text"
                        id="name"
                        aria-required="true"
                        aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                        @if ($errors->has('name')) aria-describedby="name-error" @endif
                        wire:model="name"
                        class="w-full rounded-md border border-hairline bg-surface px-3 py-1.5 text-sm text-ink focus:border-accent"
                    >
                </x-ui.form-field>

                <x-ui.form-field label="Kategori" for="category" :error="$errors->first('category')">
                    <select
                        id="category"
                        aria-required="true"
                        aria-invalid="{{ $errors->has('category') ? 'true' : 'false' }}"
                        @if ($errors->has('category')) aria-describedby="category-error" @endif
                        wire:model="category"
                        class="w-full rounded-md border border-hairline bg-surface px-3 py-1.5 text-sm text-ink focus:border-accent"
                    >
                        @foreach ($coaCategories as $c)
                            <option value="{{ $c->value }}" @selected((string) $category === (string) $c->value)>
                                {{ $c->label ?? $c->value }}
                            </option>
                        @endforeach
                    </select>
                </x-ui.form-field>

                <x-ui.form-field label="Saldo normal" for="normalBalance" :error="$errors->first('normalBalance')">
                    <select
                        id="normalBalance"
                        aria-required="true"
                        aria-invalid="{{ $errors->has('normalBalance') ? 'true' : 'false' }}"
                        @if ($errors->has('normalBalance')) aria-describedby="normalBalance-error" @endif
                        wire:model="normalBalance"
                        class="w-full rounded-md border border-hairline bg-surface px-3 py-1.5 text-sm text-ink focus-border-accent"
                    >
                        @foreach ($normalBalances as $n)
                            <option value="{{ $n->value }}" @selected((string) $normalBalance === (string) $n->value)>
                                {{ $n->label ?? $n->value }}
                            </option>
                        @endforeach
                    </select>
                </x-ui.form-field>

                <x-ui.form-field label="Header akun" for="isHeader" :error="$errors->first('isHeader')">
                    <label class="flex items-center gap-2 text-xs text-ink-soft">
                        <input
                            type="checkbox"
                            wire:model="isHeader"
                            class="h-4 w-4 rounded-sm border-hairline text-accent focus:ring-accent"
                        >
                        Header akun (grup postable children)
                    </label>
                </x-ui.form-field>

                <x-ui.form-field label="RAK Antar Kantor" for="isRak" :error="$errors->first('isRak')">
                    <label class="flex items-center gap-2 text-xs text-ink-soft">
                        <input
                            type="checkbox"
                            wire:model="isRak"
                            class="h-4 w-4 rounded-sm border-hairline text-accent focus:ring-accent"
                        >
                        Akun RAK antar kantor (1-80-01-00 / 2-80-01-00)
                    </label>
                </x-ui.form-field>

                <x-ui.form-field label="Alasan perubahan" for="reason" :error="$errors->first('reason')" helper="Jelaskan dasar perubahan; tersimpan di audit trail." required>
                    <textarea
                        id="reason"
                        wire:model="reason"
                        rows="3"
                        maxlength="500"
                        aria-required="true"
                        aria-invalid="{{ $errors->has('reason') ? 'true' : 'false' }}"
                        @if ($errors->has('reason')) aria-describedby="reason-error" @endif
                        placeholder="Contoh: penambahan akun baru untuk transaksi setoran awal"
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