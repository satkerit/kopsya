<?php

declare(strict_types=1);

namespace App\Domain\Financing\Contracts;

use App\Domain\Financing\Models\FinancingAccount;

interface FinancingAkad
{
    /** @param array<string, mixed> $data */
    public function validate(array $data): void;

    /** @param array<string, mixed> $data */
    public function activate(FinancingAccount $account, array $data = []): void;
}
