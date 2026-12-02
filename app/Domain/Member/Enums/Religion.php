<?php

declare(strict_types=1);

namespace App\Domain\Member\Enums;

enum Religion: string
{
    case ISLAM = 'ISLAM';
    case KRISTEN = 'KRISTEN';
    case KATOLIK = 'KATOLIK';
    case HINDU = 'HINDU';
    case BUDDHA = 'BUDDHA';
    case KHONGHUCU = 'KHONGHUCU';
    case LAINNYA = 'LAINNYA';
}
