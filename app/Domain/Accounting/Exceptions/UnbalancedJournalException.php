<?php

declare(strict_types=1);

namespace App\Domain\Accounting\Exceptions;

use RuntimeException;

final class UnbalancedJournalException extends RuntimeException
{
    public function __construct(
        private readonly int $branchId,
        private readonly string $debit,
        private readonly string $credit,
    ) {
        parent::__construct("Jurnal tidak seimbang: debit {$debit} != kredit {$credit}.");
    }

    /**
     * @return array<string, int|string>
     */
    public function context(): array
    {
        return ['branch_id' => $this->branchId, 'total_debit' => $this->debit, 'total_credit' => $this->credit];
    }
}
