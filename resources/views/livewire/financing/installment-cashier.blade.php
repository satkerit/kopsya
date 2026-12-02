<div class="space-y-6 max-w-4xl">
    <h1 class="text-xl font-semibold text-slate-900">Kasir Angsuran</h1>
    @if (session('financing-status'))<div role="status" class="rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-900">{{ session('financing-status') }}</div>@endif
    <form wire:submit="pay" class="grid gap-3 sm:grid-cols-4 rounded-lg border border-slate-200 bg-white p-4">
        <div><label class="text-sm font-medium">Akun</label><select wire:model.live="accountId" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm"><option value="">Pilih</option>@foreach($this->accounts as $a)<option value="{{ $a->id }}">{{ $a->account_number }}</option>@endforeach</select>@error('accountId')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
        <div><label class="text-sm font-medium">Angsuran #</label><input wire:model="installmentNo" type="number" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">@error('installmentNo')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
        <div><label class="text-sm font-medium">Nominal</label><input wire:model="amount" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">@error('amount')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
        <div class="flex items-end"><button class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-medium text-white">Bayar</button></div>
    </form>
    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-4 py-2">#</th><th class="px-4 py-2">Jatuh Tempo</th><th class="px-4 py-2 text-right">Pokok</th><th class="px-4 py-2 text-right">Margin</th><th class="px-4 py-2">Lunas</th></tr></thead>
        <tbody class="divide-y divide-slate-100">@forelse($this->schedules as $s)<tr><td class="px-4 py-2">{{ $s->installment_no }}</td><td class="px-4 py-2">{{ $s->due_date }}</td><td class="px-4 py-2 text-right font-mono text-xs">{{ $s->principal_due }}</td><td class="px-4 py-2 text-right font-mono text-xs">{{ $s->margin_due }}</td><td class="px-4 py-2">{{ $s->paid_at ? 'Ya' : '-' }}</td></tr>@empty<tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Pilih akun untuk melihat jadwal.</td></tr>@endforelse</tbody></table>
    </div>
    <div>{{ $this->schedules->links() }}</div>
</div>
