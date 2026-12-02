<div class="space-y-6">
    <x-ui.page-header
        eyebrow="Teller"
        title="Buku Tabungan (Passbook)"
        :subtitle="$this->account ? $this->account->account_number . ' · ' . $this->account->member_name . ' (' . $this->account->cif . ')' : null"
        :breadcrumbs="[['label' => 'Teller', 'url' => route('teller.index')], ['label' => 'Passbook']]"
    />

    @if ($this->transactions->isEmpty())
        <x-ui.empty-state
            title="Belum ada transaksi"
            description="Mutasi akan muncul di sini setelah transaksi pertama diposting."
        />
    @else
        <x-ui.data-table caption="Mutasi rekening tabungan beserta saldo setelah transaksi">
            <x-slot:head>
                <tr>
                    <th scope="col" class="px-4 py-3">Tanggal</th>
                    <th scope="col" class="px-4 py-3">Jenis</th>
                    <th scope="col" class="px-4 py-3 text-right">Nominal</th>
                    <th scope="col" class="px-4 py-3 text-right">Saldo</th>
                    <th scope="col" class="px-4 py-3">Keterangan</th>
                </tr>
            </x-slot:head>

            @foreach ($this->transactions as $t)
                <tr wire:key="pb-{{ $t->id }}-{{ $t->trx_date }}">
                    <td class="whitespace-nowrap px-4 py-3 text-sm text-ink-soft">
                        <x-ui.date :value="$t->trx_date" />
                    </td>
                    <td class="whitespace-nowrap px-4 py-3">
                        <x-ui.status-badge :status="$t->type" />
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-right text-sm">
                        <x-ui.money :amount="$t->amount" :tone="$t->type === 'WITHDRAWAL' ? 'debit' : 'kredit'" />
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-right text-sm">
                        <x-ui.money :amount="$t->balance_after" />
                    </td>
                    <td class="px-4 py-3 text-sm text-ink-soft">{{ $t->description }}</td>
                </tr>
            @endforeach
        </x-ui.data-table>

        <div>{{ $this->transactions->links() }}</div>
    @endif
</div>
