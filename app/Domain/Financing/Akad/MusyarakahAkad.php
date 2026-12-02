<?php

declare(strict_types=1);

namespace App\Domain\Financing\Akad;

use App\Domain\Financing\Contracts\FinancingAkad;
use App\Domain\Financing\Models\FinancingAccount;
use App\Support\Money;

final class MusyarakahAkad implements FinancingAkad
{
    /** @param array<string, mixed> $data */
    public function validate(array $data): void {}

    /** @param array<string, mixed> $data */
    public function activate(FinancingAccount $account, array $data = []): void
    {
        $principal = Money::add((string) $account->principal_amount, '0', 2);
        $account->forceFill([
            'outstanding_principal' => $principal,
            'selling_price' => Money::add($principal, Money::add((string) $account->margin_amount, '0', 2)),
        ])->save();
    }

    public function recalculateHishshah(FinancingAccount $account, string $principalPaid): void
    {
        $outstanding = Money::sub(Money::add((string) $account->outstanding_principal, '0', 2), Money::add($principalPaid, '0', 2));
        if (Money::cmp($outstanding, '0.00') === -1) {
            $outstanding = '0.00';
        }
        $account->forceFill(['outstanding_principal' => $outstanding])->save();
    }
}
