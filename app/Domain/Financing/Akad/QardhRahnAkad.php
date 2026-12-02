<?php

declare(strict_types=1);

namespace App\Domain\Financing\Akad;

use App\Domain\Financing\Contracts\FinancingAkad;
use App\Domain\Financing\Exceptions\ShariaRuleViolationException;
use App\Domain\Financing\Models\FinancingAccount;
use App\Support\Money;

final class QardhRahnAkad implements FinancingAkad
{
    /** @param array<string, mixed> $data */
    public function validate(array $data): void
    {
        $margin = Money::add((string) ($data['margin_amount'] ?? '0'), '0', 2);
        if (Money::cmp($margin, '0.00') === 1) {
            throw new ShariaRuleViolationException('Qardh/Rahn tidak boleh memiliki margin.');
        }
    }

    /** @param array<string, mixed> $data */
    public function activate(FinancingAccount $account, array $data = []): void
    {
        $account->forceFill([
            'margin_amount' => '0.00',
            'selling_price' => Money::add((string) $account->principal_amount, '0', 2),
            'outstanding_principal' => Money::add((string) $account->principal_amount, '0', 2),
            'outstanding_margin' => '0.00',
        ])->save();
    }
}
