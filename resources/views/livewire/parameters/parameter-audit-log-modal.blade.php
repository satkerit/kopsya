<x-ui.modal title="Log Audit: {{ $this->parameter->label }}" closeEvent="$parent.closeAudit" maxWidth="max-w-3xl">
    <div class="mb-3">
        <code class="font-mono text-xs text-ink-soft">{{ $this->parameter->param_key }}</code>
    </div>

    <div wire:loading.delay class="py-6 text-center text-xs text-ink-soft">Memuat log…</div>

    @if ($this->logs->isEmpty())
        <x-ui.empty-state
            title="Belum ada log audit"
            description="Belum ada perubahan yang disetujui untuk parameter ini."
        />
    @else
        <x-ui.data-table caption="Log audit perubahan parameter {{ $this->parameter->param_key }}" density="compact">
            <x-slot:head>
                <tr>
                    <th scope="col" class="px-3 py-2.5">Waktu</th>
                    <th scope="col" class="px-3 py-2.5 text-right">Nilai lama</th>
                    <th scope="col" class="px-3 py-2.5 text-right">Nilai baru</th>
                    <th scope="col" class="px-3 py-2.5">Cabang</th>
                    <th scope="col" class="px-3 py-2.5">Pembuat</th>
                    <th scope="col" class="px-3 py-2.5">Penyetuju</th>
                </tr>
            </x-slot:head>

            @foreach ($this->logs as $log)
                <tr wire:key="audit-{{ $log->id }}">
                    <td class="whitespace-nowrap px-3 py-2.5 text-xs text-ink-soft">
                        <x-ui.date :value="$log->created_at" with-time />
                    </td>
                    <td class="px-3 py-2.5 text-right text-xs tabular-nums text-ink-soft">
                        {{ $log->old_value ?? '—' }}
                    </td>
                    <td class="px-3 py-2.5 text-right text-xs font-medium tabular-nums text-ink">
                        {{ $log->new_value }}
                    </td>
                    <td class="px-3 py-2.5 text-xs text-ink-soft">
                        {{ $log->branch?->name ?? 'Global' }}
                    </td>
                    <td class="px-3 py-2.5 text-xs text-ink-soft">{{ $log->changedBy?->name ?? '—' }}</td>
                    <td class="px-3 py-2.5 text-xs text-ink-soft">{{ $log->approvedBy?->name ?? '—' }}</td>
                </tr>
            @endforeach

            <x-slot:foot>
                <tr>
                    <td colspan="6" class="px-3 py-2">
                        {{ $this->logs->links() }}
                    </td>
                </tr>
            </x-slot:foot>
        </x-ui.data-table>
    @endif
</x-ui.modal>
