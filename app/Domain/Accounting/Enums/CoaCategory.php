<?php

declare(strict_types=1);

namespace App\Domain\Accounting\Enums;

/**
 * Chart of Accounts classification (docs/03 §4). The stored value must stay in
 * lock-step with the `chk_coa_accounts_category` CHECK constraint.
 */
enum CoaCategory: string
{
    case ASSET = 'ASSET';
    case LIABILITY = 'LIABILITY';
    case TEMPORARY_SYIRKAH = 'TEMPORARY_SYIRKAH';
    case EQUITY = 'EQUITY';
    case REVENUE = 'REVENUE';
    case EXPENSE = 'EXPENSE';
    case ZAKAT_FUND = 'ZAKAT_FUND';
    case BENEVOLENT_FUND = 'BENEVOLENT_FUND';
}
