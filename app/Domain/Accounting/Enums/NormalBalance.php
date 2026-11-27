<?php

declare(strict_types=1);

namespace App\Domain\Accounting\Enums;

/**
 * The side on which an account increases. Mirrors the
 * `chk_coa_accounts_normal_balance` CHECK constraint (docs/03 §4).
 */
enum NormalBalance: string
{
    case DEBIT = 'DEBIT';
    case CREDIT = 'CREDIT';
}
