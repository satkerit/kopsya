<div class="space-y-6">
    @if (session('parameter-status'))
        <div class="rounded-md border border-success/25 bg-success/10 p-3 text-sm text-success" role="status">
            {{ session('parameter-status') }}
        </div>
    @endif

    @error('approval')
        <div class="rounded-md border border-danger/25 bg-danger/10 p-3 text-sm text-danger" role="alert">{{ $message }}</div>
    @enderror
    @error('rejectionReason')
        <div class="rounded-md border border-danger/25 bg-danger/10 p-3 text-sm text-danger" role="alert">{{ $message }}</div>
    @enderror

    <x-ui.page-header
        eyebrow="Administrasi"
        title="Parameter Sistem"
        subtitle="Kelola nilai parameter operasional seluruh cabang melalui maker-checker."
        :breadcrumbs="[['label' => 'Administrasi'], ['label' => 'Parameter Sistem']]"
    />

    {{-- Tab grup parameter --}}
    <div
        class="-mb-px flex flex-wrap gap-x-1 border-b border-hairline"
        role="tablist"
        aria-label="Grup parameter"
        x-data="{
            focusTab(offset) {
                const tabs = Array.from($el.querySelectorAll('[role=\'tab\']'));
                const index = tabs.indexOf(document.activeElement);
                if (index === -1) return;
                tabs[(index + offset + tabs.length) % tabs.length].focus();
            }
        }"
        x-on:keydown.arrow-right.prevent="focusTab(1)"
        x-on:keydown.arrow-left.prevent="focusTab(-1)"
        x-on:keydown.home.prevent="$el.querySelector('[role=\'tab\']').focus()"
        x-on:keydown.end.prevent="Array.from($el.querySelectorAll('[role=\'tab\']')).pop().focus()"
    >
        @foreach ($this->groups as $group)
            <button
                type="button"
                id="param-tab-{{ $group->code }}"
                role="tab"
                wire:click="$set('tab', '{{ $group->code }}')"
                aria-selected="{{ $tab === $group->code ? 'true' : 'false' }}"
                aria-controls="parameter-panel"
                tabindex="{{ $tab === $group->code ? '0' : '-1' }}"
                class="rounded-t-md border-b-2 px-3.5 py-2.5 text-xs font-semibold transition-colors duration-150
                    {{ $tab === $group->code
                        ? 'border-accent text-accent'
                        : 'border-transparent text-ink-soft hover:border-hairline hover:text-ink' }}"
            >
                {{ $group->name }}
            </button>
        @endforeach
    </div>

    <div id="parameter-panel" role="tabpanel" aria-labelledby="param-tab-{{ $tab }}" tabindex="0" class="space-y-4">
        <x-ui.filter-bar label="Cari parameter" :count="$this->parameters->total()" count-label="parameter">
            <x-ui.form-field label="Kata kunci" for="parameter-search" helper="Kunci teknis, label, atau deskripsi.">
                <input
                    id="parameter-search"
                    type="search"
                    wire:model.live.debounce.300ms="q"
                    placeholder="Contoh: nisbah, ta'zir, murabahah"
                    class="w-full rounded-md border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:border-accent"
                />
            </x-ui.form-field>

            <p class="self-end text-xs text-ink-soft sm:col-span-2 lg:col-span-3" aria-live="polite" wire:loading.delay wire:target="q">
                Mencari…
            </p>
        </x-ui.filter-bar>

        <div wire:loading.class="opacity-60" wire:target="tab,q">
            @if ($this->parameters->isEmpty())
                <x-ui.empty-state
                    title="Tidak ada parameter"
                    description="Tidak ada parameter yang cocok dengan grup atau pencarian ini."
                />
            @else
                <x-ui.data-table caption="Daftar parameter pada grup {{ $tab }}">
                    <x-slot:head>
                        <tr>
                            <th scope="col" class="px-4 py-2.5">Kunci</th>
                            <th scope="col" class="px-4 py-2.5">Label</th>
                            <th scope="col" class="px-4 py-2.5 text-right">Nilai aktif</th>
                            <th scope="col" class="px-4 py-2.5">Tipe</th>
                            <th scope="col" class="px-4 py-2.5">Pembaruan terakhir</th>
                            <th scope="col" class="px-4 py-2.5"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </x-slot:head>

                    @foreach ($this->parameters as $param)
                        <tr wire:key="param-{{ $param->id }}">
                            <td class="px-4 py-2.5">
                                <code class="font-mono text-xs text-ink">{{ $param->param_key }}</code>
                                @if ($param->is_critical)
                                    <x-ui.status-badge variant="warning" class="ml-1">Kritis</x-ui.status-badge>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-sm text-ink">
                                {{ $param->label }}
                                @if ($param->description)
                                    <p class="mt-0.5 text-xs text-ink-soft">{{ $param->description }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-right text-sm tabular-nums text-ink">
                                {{ $param->current_value }}
                            </td>
                            <td class="px-4 py-2.5">
                                <x-ui.status-badge>{{ \Illuminate\Support\Str::headline($param->data_type->value) }}</x-ui.status-badge>
                            </td>
                            <td class="px-4 py-2.5 text-xs text-ink-soft">
                                @if ($param->updated_at)
                                    <x-ui.date :value="$param->updated_at" with-time />
                                    @if ($param->updatedBy)
                                        <span class="block">oleh {{ $param->updatedBy->name }}</span>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-2.5">
                                <div class="flex items-center justify-end gap-2">
                                    @if ($this->canRequest)
                                        <x-ui.button
                                            type="button"
                                            variant="secondary"
                                            size="sm"
                                            wire:click="$dispatch('open-parameter-form', { parameterId: {{ $param->id }} })"
                                        >
                                            Ajukan
                                        </x-ui.button>
                                    @endif
                                    <x-ui.button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        wire:click="openAudit({{ $param->id }})"
                                    >
                                        Log
                                    </x-ui.button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.data-table>

                <div>{{ $this->parameters->links() }}</div>
            @endif
        </div>
    </div>

    {{-- Antrean persetujuan maker-checker --}}
    @if ($this->canApprove && $this->pendingRequests->isNotEmpty())
        <section class="mt-8 space-y-3" aria-labelledby="antrean-persetujuan">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 id="antrean-persetujuan" class="text-sm font-semibold text-ink">Antrean persetujuan</h2>
                    <p class="mt-0.5 text-xs text-ink-soft">
                        {{ $this->pendingRequests->count() }} pengajuan menunggu · alur
                        <span class="font-semibold text-ink">1 Periksa → 2 Setujui</span>
                    </p>
                </div>
            </div>

            <div class="space-y-3">
                @foreach ($this->pendingRequests as $req)
                    @php $param = $req->parameter; @endphp
                    <article class="rounded-lg border border-hairline bg-surface p-4">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0 space-y-1">
                                <p class="text-sm font-semibold text-ink">
                                    {{ $param?->label }}
                                    <code class="ml-1 font-mono text-xs font-normal text-ink-soft">{{ $param?->param_key }}</code>
                                </p>

                                <p class="text-xs text-ink-soft">
                                    Nilai lama
                                    <span class="ml-1 tabular-nums font-semibold text-ink">{{ $param?->current_value }}</span>
                                    <span class="mx-1.5 text-ink-soft/60" aria-hidden="true">→</span>
                                    Nilai baru
                                    <span class="ml-1 tabular-nums font-semibold text-accent">{{ $req->requested_value }}</span>
                                </p>

                                <p class="text-xs text-ink-soft">
                                    Diajukan oleh {{ $req->requestedBy?->name ?? '—' }}
                                    @if ($req->branch)
                                        untuk cabang {{ $req->branch->name }}
                                    @endif
                                    <time datetime="{{ $req->requested_at?->toIso8601String() }}">
                                        ({{ $req->requested_at?->diffForHumans() }})
                                    </time>
                                </p>

                                @if ($req->reason)
                                    <p class="text-xs text-ink-soft">Alasan: <span class="text-ink">{{ $req->reason }}</span></p>
                                @endif
                            </div>

                            <div class="flex shrink-0 flex-wrap items-center gap-2">
                                <x-ui.confirm-button
                                    action="approveRequest({{ $req->id }})"
                                    title="Setujui perubahan parameter?"
                                    :text="$req->parameter?->label.' akan diubah menjadi '.$req->requested_value.'. Perubahan langsung berlaku setelah disetujui.'"
                                    confirm-text="Ya, setujui"
                                    tone="success"
                                    icon="question"
                                >Setujui</x-ui.confirm-button>

                                <button
                                    type="button"
                                    x-data
                                    x-on:click="window.kopsyaPrompt({
                                        title: 'Tolak pengajuan parameter?',
                                        text: @js(($req->parameter?->label ?? 'Parameter').' — nilai diajukan '.$req->requested_value),
                                        inputLabel: 'Alasan penolakan (minimal 5 karakter)',
                                        inputPlaceholder: 'Contoh: nilai belum sesuai kebijakan cabang',
                                        confirmText: 'Ya, tolak pengajuan',
                                    }).then((reason) => { if (reason) { $wire.rejectRequest({{ $req->id }}, reason) } })"
                                    class="rounded-md px-2.5 py-1.5 text-xs font-semibold text-danger transition-colors hover:bg-danger/10"
                                >Tolak</button>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <livewire:parameters.parameter-form />

    @if ($auditParameterId !== null)
        <livewire:parameters.parameter-audit-log-modal :parameterId="$auditParameterId" :key="'audit-'.$auditParameterId" />
    @endif
</div>
