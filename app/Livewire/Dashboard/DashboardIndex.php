<?php

declare(strict_types=1);

namespace App\Livewire\Dashboard;

use App\Domain\Parameter\Models\ParameterChangeRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Dashboard Operasional')]
class DashboardIndex extends Component
{
    public function render(): View
    {
        $branchId = session('active_branch_id');
        $branch = $branchId ? DB::table('branches')->where('id', $branchId)->first() : null;

        $pendingParamsCount = ParameterChangeRequest::query()
            ->where('status', 'PENDING')
            ->when($branchId, fn ($q) => $q->where(fn ($sub) => $sub->where('branch_id', $branchId)->orWhereNull('branch_id')))
            ->count();

        $journalTodayCount = DB::table('journal_headers')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->whereDate('transaction_date', now()->toDateString())
            ->count();

        $period = $branchId
            ? DB::table('accounting_periods')
                ->where('branch_id', $branchId)
                ->whereDate('business_date', now()->toDateString())
                ->first()
            : null;

        return view('livewire.dashboard.dashboard-index', [
            'branch' => $branch,
            'pendingParamsCount' => $pendingParamsCount,
            'journalTodayCount' => $journalTodayCount,
            'period' => $period,
        ]);
    }
}
