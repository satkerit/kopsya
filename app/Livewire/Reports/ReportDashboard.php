<?php

declare(strict_types=1);

namespace App\Livewire\Reports;

use App\Domain\Accounting\Reports\BalanceSheetService;
use App\Domain\Accounting\Reports\IncomeStatementService;
use App\Domain\Security\ScopeAwareRbacService;
use App\Http\Middleware\EnsureActiveBranchSelected;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Laporan Keuangan')]
final class ReportDashboard extends Component
{
    public ?int $branchId = null;

    public bool $consolidated = false;

    public function mount(): void
    {
        $branchId = (int) session(EnsureActiveBranchSelected::SESSION_KEY);
        abort_unless(
            $branchId > 0 && app(ScopeAwareRbacService::class)->allows((int) auth()->id(), $branchId, 'accounting.report.view'),
            403,
        );
    }

    /** @return array<string, mixed> */
    #[Computed]
    public function balanceSheet(): array
    {
        return app(BalanceSheetService::class)->generate($this->branchId ?: (int) session('active_branch_id'), $this->consolidated);
    }

    /** @return array<string, string> */
    #[Computed]
    public function income(): array
    {
        return app(IncomeStatementService::class)->generate($this->branchId ?: (int) session('active_branch_id'));
    }

    public function render(): View
    {
        return view('livewire.reports.report-dashboard');
    }
}
