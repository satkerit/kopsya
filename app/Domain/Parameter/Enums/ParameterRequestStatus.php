<?php

declare(strict_types=1);

namespace App\Domain\Parameter\Enums;

/**
 * Maker-checker lifecycle of a parameter change request (docs/04 §1).
 */
enum ParameterRequestStatus: string
{
    case PENDING = 'PENDING';
    case APPROVED = 'APPROVED';
    case REJECTED = 'REJECTED';
}
