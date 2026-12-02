<?php

declare(strict_types=1);

namespace App\Livewire\Closing;

use App\Domain\Closing\ShuDistributionService;
use App\Domain\Security\ScopeAwareRbacService;
use App\Http\Middleware\EnsureActiveBranchSelected;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Distribusi SHU')]
final class ShuDistributionPanel extends Component
{
    public string $yearEndDate = '';

    public string $totalShu = '0.00';

    public string $approverId = '';

    public ?string $message = null;

    public function mount(): void
    {
        $branchId = (int) session(EnsureActiveBranchSelected::SESSION_KEY);
        abort_unless(
            $branchId > 0 && app(ScopeAwareRbacService::class)->allows((int) auth()->id(), $branchId, 'closing.eoy.execute'),
            403,
        );
    }

    public function distribute(ShuDistributionService $svc): void
    {
        $this->validate([
            'yearEndDate' => ['required', 'date'],
            'totalShu' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
            'approverId' => ['required', 'integer'],
        ]);
        $svc->distribute((int) session('active_branch_id'), $this->yearEndDate, $this->totalShu, (int) auth()->id(), (int) $this->approverId);
        $this->message = 'Distribusi SHU berhasil diposting.';
    }

    public function render(): View
    {
        return view('livewire.closing.shu-distribution-panel');
    }
}
