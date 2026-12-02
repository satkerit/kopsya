<?php

declare(strict_types=1);

namespace App\Domain\Saving\Enums;

enum SavingAkadType: string
{
    case WADIAH = 'WADIAH';
    case MUDHARABAH_MUTLAQAH = 'MUDHARABAH_MUTLAQAH';
    case MUDHARABAH_MUQAYYADAH = 'MUDHARABAH_MUQAYYADAH';
}
