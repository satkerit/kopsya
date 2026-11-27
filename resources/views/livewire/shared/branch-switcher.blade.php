{{-- TASK-201: active-branch picker. Reads only what the service exposes. --}}
<div class="flex items-center gap-3">
    <label for="active-branch" class="text-sm font-medium text-slate-700">Cabang aktif</label>

    <select
        id="active-branch"
        class="rounded-md border border-slate-300 bg-white py-1.5 pl-3 pr-8 text-sm text-slate-900 focus:border-slate-500 focus:outline-none"
        wire:change="switchTo((int) $event.target.value)"
    >
        @forelse ($branches as $branch)
            <option value="{{ (int) $branch->id }}" @selected((int) $branch->id === $activeBranchId)>
                {{ $branch->code }} — {{ $branch->name }}
            </option>
        @empty
            <option value="" disabled selected>Belum ada penugasan cabang</option>
        @endforelse
    </select>
</div>