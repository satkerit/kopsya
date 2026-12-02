<?php

declare(strict_types=1);

namespace App\Domain\Financing\Akad;

use App\Domain\Financing\Contracts\FinancingAkad;
use App\Domain\Financing\Models\FinancingAccount;
use App\Support\Money;

final class IjarahAkad implements FinancingAkad
{
    /** @param array<string, mixed> $data */
    public function validate(array $data): void {}

    /** @param array<string, mixed> $data */
    public function activate(FinancingAccount $account, array $data = []): void
    {
        $principal = Money::add((string) $account->principal_amount, '0', 2);
        $margin = Money::add((string) $account->margin_amount, '0', 2);
        $account->forceFill([
            'selling_price' => Money::add($principal, $margin),
            'outstanding_principal' => $principal,
            'outstanding_margin' => $margin,
        ])->save();
    }
}
