<div class="space-y-6">
    <h1 class="text-xl font-semibold text-slate-900">Pencairan Pembiayaan</h1>
    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Akun</th><th class="px-4 py-3">Anggota</th><th class="px-4 py-3">Akad</th><th class="px-4 py-3"></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($this->accounts as $a)
                <tr wire:key="dis-{{ $a->id }}">
                    <td class="px-4 py-3 font-mono text-xs">{{ $a->account_number }}</td>
                    <td class="px-4 py-3">{{ $a->member->name ?? '-' }}</td>
                    <td class="px-4 py-3">{{ $a->akad_type->value }}</td>
                    <td class="px-4 py-3 text-right"><button wire:click="disburse({{ $a->id }})" class="text-sm font-medium text-emerald-700 hover:underline">Cairkan</button></td>
                </tr>
                @empty
                <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Tidak ada pembiayaan siap cair.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
