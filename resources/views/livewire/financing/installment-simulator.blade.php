<div class="space-y-6 max-w-3xl">
    <h1 class="text-xl font-semibold text-slate-900">Simulasi Angsuran</h1>
    <div class="grid gap-3 sm:grid-cols-4 rounded-lg border border-slate-200 bg-white p-4">
        <div><label class="text-sm font-medium">Pokok</label><input wire:model="principal" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm"></div>
        <div><label class="text-sm font-medium">Margin</label><input wire:model="margin" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm"></div>
        <div><label class="text-sm font-medium">Tenor</label><input wire:model="tenor" type="number" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm"></div>
        <div class="flex items-end"><button wire:click="simulate" type="button" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-medium text-white">Hitung</button></div>
    </div>
    @if ($rows)
    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white"><table class="min-w-full text-sm divide-y divide-slate-200"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-4 py-2">#</th><th class="px-4 py-2 text-right">Pokok</th><th class="px-4 py-2 text-right">Margin</th><th class="px-4 py-2 text-right">Total</th></tr></thead><tbody class="divide-y divide-slate-100">@foreach($rows as $r)<tr><td class="px-4 py-2">{{ $r['no'] }}</td><td class="px-4 py-2 text-right font-mono text-xs">{{ $r['principal'] }}</td><td class="px-4 py-2 text-right font-mono text-xs">{{ $r['margin'] }}</td><td class="px-4 py-2 text-right font-mono text-xs">{{ $r['total'] }}</td></tr>@endforeach</tbody></table></div>
    @endif
</div>
