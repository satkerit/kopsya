<?php

declare(strict_types=1);

namespace App\Domain\Member\Enums;

enum IdentityType: string
{
    case E_KTP = 'E_KTP';
    case KTP = 'KTP';
    case PASPOR = 'PASPOR';
    case KITAS = 'KITAS';
    case KITAP = 'KITAP';
}
