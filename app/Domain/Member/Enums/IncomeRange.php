<?php

declare(strict_types=1);

namespace App\Domain\Member\Enums;

enum IncomeRange: string
{
    case BELOW_2M = 'BELOW_2M';
    case R2M_5M = 'R2M_5M';
    case R5M_10M = 'R5M_10M';
    case R10M_25M = 'R10M_25M';
    case R25M_50M = 'R25M_50M';
    case ABOVE_50M = 'ABOVE_50M';
}
