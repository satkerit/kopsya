<?php

declare(strict_types=1);

namespace App\Domain\Parameter\Enums;

/**
 * Storage/parse contract for a centrally managed parameter value
 * (docs/04). DECIMAL values are handed to callers as precise strings.
 */
enum ParameterDataType: string
{
    case STRING = 'STRING';
    case INTEGER = 'INTEGER';
    case DECIMAL = 'DECIMAL';
    case BOOLEAN = 'BOOLEAN';
    case JSON = 'JSON';
    case COA_ID = 'COA_ID';
}
