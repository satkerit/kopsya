<?php

declare(strict_types=1);

namespace App\Livewire\Parameters;

use App\Domain\Parameter\Models\ParameterAuditLog;
use App\Domain\Parameter\Models\SystemParameter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Read-only audit trail for one parameter. Rows are append-only, so the list is
 * paginated newest-first and never edited from the UI.
 */
final class ParameterAuditLogModal extends Component
{
    use WithPagination;

    public int $parameterId;

    public function mount(int $parameterId): void
    {
        $this->parameterId = $parameterId;
        $this->authorize('viewAny', SystemParameter::class);
    }

    #[Computed]
    public function parameter(): SystemParameter
    {
        return SystemParameter::query()->findOrFail($this->parameterId);
    }

    /** @return LengthAwarePaginator<int, ParameterAuditLog> */
    #[Computed]
    public function logs(): LengthAwarePaginator
    {
        return ParameterAuditLog::query()
            ->where('parameter_id', $this->parameterId)
            ->with(['branch:id,code,name', 'changedBy:id,name', 'approvedBy:id,name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'auditPage');
    }

    public function render(): View
    {
        return view('livewire.parameters.parameter-audit-log-modal');
    }
}
