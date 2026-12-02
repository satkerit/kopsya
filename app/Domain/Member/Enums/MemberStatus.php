<?php

declare(strict_types=1);

namespace App\Domain\Member\Enums;

enum MemberStatus: string
{
    case CALON_ANGGOTA = 'CALON_ANGGOTA';
    case ANGGOTA_PENUH = 'ANGGOTA_PENUH';
}
