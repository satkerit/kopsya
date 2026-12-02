<?php

declare(strict_types=1);

namespace App\Domain\Member\Enums;

enum PurposeOfRelationship: string
{
    case SIMPANAN = 'SIMPANAN';
    case PEMBIAYAAN = 'PEMBIAYAAN';
    case TRANSAKSI_RUTIN = 'TRANSAKSI_RUTIN';
    case INVESTASI = 'INVESTASI';
    case LAINNYA = 'LAINNYA';
}
