<?php

declare(strict_types=1);

namespace App\Domain\Member\Enums;

enum Gender: string
{
    case MALE = 'MALE';
    case FEMALE = 'FEMALE';
}
