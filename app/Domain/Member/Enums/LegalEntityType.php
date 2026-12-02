<?php

declare(strict_types=1);

namespace App\Domain\Member\Enums;

enum LegalEntityType: string
{
    case PT = 'PT';
    case CV = 'CV';
    case KOPERASI = 'KOPERASI';
    case YAYASAN = 'YAYASAN';
    case FIRMA = 'FIRMA';
    case PERUM = 'PERUM';
    case PERSERO = 'PERSERO';
    case LAINNYA = 'LAINNYA';
}
