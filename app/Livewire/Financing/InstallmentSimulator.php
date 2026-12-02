<?php

declare(strict_types=1);

namespace App\Livewire\Financing;

use App\Domain\Financing\Models\FinancingAccount;
use App\Support\Money;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Simulasi Angsuran')]
final class InstallmentSimulator extends Component
{
    public string $principal = '0.00';

    public string $margin = '0.00';

    public int $tenor = 12;

    /** @var list<array<string, string>> */
    public array $rows = [];

    public function mount(): void
    {
        $this->authorize('viewAny', FinancingAccount::class);
    }

    public function simulate(): void
    {
        $this->validate([
            'principal' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
            'margin' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
            'tenor' => ['required', 'integer', 'min:1', 'max:360'],
        ]);

        $p = Money::add($this->principal, '0', 2);
        $m = Money::add($this->margin, '0', 2);
        $n = max(1, $this->tenor);
        $pPer = Money::div($p, (string) $n, 2);
        $mPer = Money::div($m, (string) $n, 2);
        $rows = [];
        $pRem = $p;
        $mRem = $m;
        for ($i = 1; $i <= $n; $i++) {
            $pp = $i === $n ? $pRem : $pPer;
            $mm = $i === $n ? $mRem : $mPer;
            $pRem = Money::sub($pRem, $pp);
            $mRem = Money::sub($mRem, $mm);
            $rows[] = ['no' => (string) $i, 'principal' => $pp, 'margin' => $mm, 'total' => Money::add($pp, $mm)];
        }
        $this->rows = $rows;
    }

    public function render(): View
    {
        return view('livewire.financing.installment-simulator');
    }
}
