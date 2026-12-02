<?php

declare(strict_types=1);

namespace App\Domain\Member\Enums;

enum MemberType: string
{
    case INDIVIDUAL = 'INDIVIDUAL';
    case LEGAL_ENTITY = 'LEGAL_ENTITY';
}
