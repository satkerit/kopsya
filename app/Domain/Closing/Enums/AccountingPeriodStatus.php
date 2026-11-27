<?php

declare(strict_types=1);

namespace App\Domain\Closing\Enums;

/**
 * Book status of a single branch/business-date period. Posting is rejected
 * while a date is CLOSED (AGENTS.md §3.C.3).
 */
enum AccountingPeriodStatus: string
{
    case OPEN = 'OPEN';
    case CLOSING_IN_PROGRESS = 'CLOSING_IN_PROGRESS';
    case CLOSED = 'CLOSED';
}
