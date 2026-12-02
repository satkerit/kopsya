<?php

declare(strict_types=1);

namespace App\Domain\Financing\Enums;

enum FinancingAkadType: string
{
    case MURABAHAH = 'MURABAHAH';
    case MUDHARABAH = 'MUDHARABAH';
    case MUSYARAKAH = 'MUSYARAKAH';
    case MMQ = 'MMQ';
    case QARDH = 'QARDH';
    case RAHN = 'RAHN';
    case IMBT = 'IMBT';
}
