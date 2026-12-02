{{-- TASK-201: active-branch picker. Reads only what the service exposes. --}}
<div class="flex items-center gap-2">
    <label for="active-branch" class="sr-only">Cabang aktif</label>

    <span class="hidden text-ink-soft sm:inline-flex" aria-hidden="true">
        <x-ui.icon name="branch" class="h-4 w-4" />
    </span>

    <select
        id="active-branch"
        class="max-w-[14rem] truncate rounded-md border border-hairline bg-surface py-1.5 pl-2.5 pr-8 text-sm text-ink focus:border-accent"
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
