<?php

declare(strict_types=1);

namespace App\Domain\Financing\Enums;

enum FinancingStatus: string
{
    case SUBMITTED = 'SUBMITTED';
    case APPROVED = 'APPROVED';
    case ACTIVE = 'ACTIVE';
    case SETTLED = 'SETTLED';
    case WRITTEN_OFF = 'WRITTEN_OFF';
}
