<?php

declare(strict_types=1);

namespace App\Domain\Member\Enums;

enum SourceOfFund: string
{
    case GAJI = 'GAJI';
    case HASIL_USAHA = 'HASIL_USAHA';
    case WARISAN = 'WARISAN';
    case HIBAH = 'HIBAH';
    case INVESTASI = 'INVESTASI';
    case LAINNYA = 'LAINNYA';
}
