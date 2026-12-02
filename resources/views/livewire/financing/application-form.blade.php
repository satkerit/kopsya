<div class="max-w-3xl space-y-6">
    <x-ui.page-header
        eyebrow="Pembiayaan"
        title="Pengajuan Pembiayaan"
        subtitle="Tiga langkah terpandu: pilih anggota dan produk, susun akad, lalu periksa ringkasan."
        :breadcrumbs="[['label' => 'Pembiayaan'], ['label' => 'Pengajuan']]"
    />

    <x-ui.stepper
        :steps="['Anggota & produk', 'Akad', 'Ringkasan']"
        :current="$step"
    />

    <form wire:submit="submit" class="space-y-6">
        @if ($step === 1)
            <x-ui.card title="1. Anggota & produk" subtitle="Pilih anggota cabang aktif dan produk pembiayaan yang sesuai.">
                <div class="space-y-4">
                    <x-ui.form-field
                        label="Anggota"
                        for="financing-member"
                        :error="$errors->first('member_id')"
                        helper="Hanya anggota pada cabang aktif yang ditampilkan."
                        required
                    >
                        <select
                            id="financing-member"
                            wire:model.live="member_id"
                            aria-required="true"
                            aria-invalid="{{ $errors->has('member_id') ? 'true' : 'false' }}"
                            @if ($errors->has('member_id')) aria-describedby="financing-member-error" @endif
                            class="w-full rounded-md border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:border-accent"
                        >
                            <option value="">— Pilih anggota —</option>
                            @foreach ($this->members as $member)
                                <option value="{{ $member->id }}">{{ $member->cif }} — {{ $member->name }}</option>
                            @endforeach
                        </select>
                    </x-ui.form-field>

                    <x-ui.form-field
                        label="Produk pembiayaan"
                        for="financing-product"
                        :error="$errors->first('financing_product_id')"
                        helper="Akad mengikuti produk yang dipilih."
                        required
                    >
                        <select
                            id="financing-product"
                            wire:model.live="financing_product_id"
                            aria-required="true"
                            aria-invalid="{{ $errors->has('financing_product_id') ? 'true' : 'false' }}"
                            @if ($errors->has('financing_product_id')) aria-describedby="financing-product-error" @endif
                            class="w-full rounded-md border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:border-accent"
                        >
                            <option value="">— Pilih produk —</option>
                            @foreach ($this->products as $product)
                                <option value="{{ $product->id }}">{{ $product->code }} — {{ $product->name }}</option>
                            @endforeach
                        </select>
                    </x-ui.form-field>

                    <x-ui.form-field
                        label="Nomor akun pembiayaan"
                        for="financing-account"
                        :error="$errors->first('account_number')"
                        helper="Nomor akun yang tercatat pada sistem, maksimal 30 karakter."
                        required
                    >
                        <input
                            id="financing-account"
                            type="text"
                            wire:model="account_number"
                            maxlength="30"
                            autocomplete="off"
                            aria-required="true"
                            aria-invalid="{{ $errors->has('account_number') ? 'true' : 'false' }}"
                            @if ($errors->has('account_number')) aria-describedby="financing-account-error" @endif
                            class="w-full rounded-md border border-hairline bg-surface px-3 py-2 font-mono text-sm text-ink focus:border-accent"
                        />
                    </x-ui.form-field>
                </div>
            </x-ui.card>
        @elseif ($step === 2)
            <x-ui.card title="2. Akad" subtitle="Harga jual dikunci saat akad aktif; periksa pokok, margin, dan tenor.">
                <div class="space-y-4">
                    <x-ui.form-field
                        label="Jenis akad"
                        for="financing-akad"
                        :error="$errors->first('akad_type')"
                        helper="Terisi otomatis dari produk, dapat disesuaikan bila produk mendukung lebih dari satu akad."
                        required
                    >
                        <select
                            id="financing-akad"
                            wire:model="akad_type"
                            aria-required="true"
                            aria-invalid="{{ $errors->has('akad_type') ? 'true' : 'false' }}"
                            @if ($errors->has('akad_type')) aria-describedby="financing-akad-error" @endif
                            class="w-full rounded-md border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:border-accent"
                        >
                            @foreach (\App\Domain\Financing\Enums\FinancingAkadType::cases() as $akad)
                                <option value="{{ $akad->value }}">{{ \App\Support\Labels::status($akad->value) }}</option>
                            @endforeach
                        </select>
                    </x-ui.form-field>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <x-ui.form-field
                            label="Pokok"
                            for="financing-principal"
                            :error="$errors->first('principal_amount')"
                            helper="Rupiah, dua desimal."
                            required
                        >
                            <input
                                id="financing-principal"
                                type="text"
                                inputmode="decimal"
                                wire:model.live.debounce.300ms="principal_amount"
                                aria-required="true"
                                aria-invalid="{{ $errors->has('principal_amount') ? 'true' : 'false' }}"
                                @if ($errors->has('principal_amount')) aria-describedby="financing-principal-error" @endif
                                class="w-full rounded-md border border-hairline bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-accent"
                            />
                        </x-ui.form-field>

                        <x-ui.form-field
                            label="Margin"
                            for="financing-margin"
                            :error="$errors->first('margin_amount')"
                            helper="Terkunci setelah akad aktif."
                            required
                        >
                            <input
                                id="financing-margin"
                                type="text"
                                inputmode="decimal"
                                wire:model.live.debounce.300ms="margin_amount"
                                aria-required="true"
                                aria-invalid="{{ $errors->has('margin_amount') ? 'true' : 'false' }}"
                                @if ($errors->has('margin_amount')) aria-describedby="financing-margin-error" @endif
                                class="w-full rounded-md border border-hairline bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-accent"
                            />
                        </x-ui.form-field>

                        <x-ui.form-field
                            label="Tenor (bulan)"
                            for="financing-tenor"
                            :error="$errors->first('tenor_months')"
                            helper="Minimal 1 bulan."
                            required
                        >
                            <input
                                id="financing-tenor"
                                type="number"
                                min="1"
                                wire:model.live.debounce.300ms="tenor_months"
                                aria-required="true"
                                aria-invalid="{{ $errors->has('tenor_months') ? 'true' : 'false' }}"
                                @if ($errors->has('tenor_months')) aria-describedby="financing-tenor-error" @endif
                                class="w-full rounded-md border border-hairline bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-accent"
                            />
                        </x-ui.form-field>
                    </div>

                    <div class="rounded-md border border-hairline bg-ivory/70 px-4 py-3">
                        <dl class="grid gap-2 text-sm sm:grid-cols-2">
                            <div class="flex items-baseline justify-between gap-3">
                                <dt class="text-ink-soft">Total harga jual</dt>
                                <dd class="font-semibold tabular-nums text-ink">
                                    <x-ui.money :amount="$this->totalPrice" />
                                </dd>
                            </div>
                            <div class="flex items-baseline justify-between gap-3">
                                <dt class="text-ink-soft">Angsuran per bulan</dt>
                                <dd class="font-semibold tabular-nums text-ink">
                                    <x-ui.money :amount="$this->monthlyInstallment" />
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </x-ui.card>
        @else
            <x-ui.card title="3. Ringkasan akad" subtitle="Periksa sekali lagi. Setelah diajukan, pengajuan masuk antrean persetujuan.">
                <dl class="divide-y divide-hairline text-sm">
                    <div class="flex items-baseline justify-between gap-4 py-2.5">
                        <dt class="text-ink-soft">Anggota</dt>
                        <dd class="text-right text-ink">
                            {{ $this->selectedMember?->name ?? '—' }}
                            <span class="block font-mono text-xs text-ink-soft">{{ $this->selectedMember?->cif }}</span>
                        </dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-4 py-2.5">
                        <dt class="text-ink-soft">Produk</dt>
                        <dd class="text-right text-ink">
                            {{ $this->selectedProduct?->name ?? '—' }}
                            <span class="block font-mono text-xs text-ink-soft">{{ $this->selectedProduct?->code }}</span>
                        </dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-4 py-2.5">
                        <dt class="text-ink-soft">Akad</dt>
                        <dd class="text-right text-ink">{{ \App\Support\Labels::status($akad_type) }}</dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-4 py-2.5">
                        <dt class="text-ink-soft">Nomor akun</dt>
                        <dd class="text-right font-mono text-xs text-ink">{{ $account_number }}</dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-4 py-2.5">
                        <dt class="text-ink-soft">Pokok</dt>
                        <dd class="text-right tabular-nums text-ink"><x-ui.money :amount="$principal_amount" /></dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-4 py-2.5">
                        <dt class="text-ink-soft">Margin</dt>
                        <dd class="text-right tabular-nums text-ink"><x-ui.money :amount="$margin_amount" /></dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-4 py-2.5">
                        <dt class="font-semibold text-ink">Total harga jual</dt>
                        <dd class="text-right font-semibold tabular-nums text-ink"><x-ui.money :amount="$this->totalPrice" /></dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-4 py-2.5">
                        <dt class="text-ink-soft">Tenor</dt>
                        <dd class="text-right tabular-nums text-ink">{{ $tenor_months }} bulan</dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-4 py-2.5">
                        <dt class="text-ink-soft">Angsuran per bulan</dt>
                        <dd class="text-right tabular-nums text-ink"><x-ui.money :amount="$this->monthlyInstallment" /></dd>
                    </div>
                </dl>
            </x-ui.card>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-hairline pt-4">
            <div>
                @if ($step > 1)
                    <x-ui.button type="button" variant="ghost" wire:click="previousStep">
                        Kembali
                    </x-ui.button>
                @endif
            </div>

            <div class="flex items-center gap-2">
                @if ($step < 3)
                    <x-ui.button type="button" wire:click="nextStep" wire:loading.attr="disabled">
                        Lanjut
                    </x-ui.button>
                @else
                    <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="submit">
                        <span wire:loading.remove wire:target="submit">Ajukan pembiayaan</span>
                        <span wire:loading wire:target="submit">Mengajukan…</span>
                    </x-ui.button>
                @endif
            </div>
        </div>
    </form>
</div>
