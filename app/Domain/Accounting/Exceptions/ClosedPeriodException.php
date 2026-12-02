<?php

declare(strict_types=1);

namespace App\Domain\Accounting\Exceptions;

use RuntimeException;

final class ClosedPeriodException extends RuntimeException
{
    public function __construct(
        private readonly int $branchId,
        private readonly string $transactionDate,
        private readonly string $status,
    ) {
        parent::__construct("Periode {$transactionDate} cabang #{$branchId} berstatus {$status}; posting ditolak.");
    }

    /**
     * @return array<string, int|string>
     */
    public function context(): array
    {
        return ['branch_id' => $this->branchId, 'transaction_date' => $this->transactionDate, 'status' => $this->status];
    }
}
