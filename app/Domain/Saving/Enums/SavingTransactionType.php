<?php

declare(strict_types=1);

namespace App\Domain\Saving\Enums;

enum SavingTransactionType: string
{
    case DEPOSIT = 'DEPOSIT';
    case WITHDRAWAL = 'WITHDRAWAL';
}
