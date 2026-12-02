<?php

declare(strict_types=1);

namespace App\Domain\Saving\Enums;

enum SavingAccountStatus: string
{
    case ACTIVE = 'ACTIVE';
    case INACTIVE = 'INACTIVE';
    case CLOSED = 'CLOSED';
}
