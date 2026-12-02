<?php

declare(strict_types=1);

namespace App\Domain\Accounting\Exceptions;

use RuntimeException;

final class InvalidCoaAccountException extends RuntimeException
{
    public function __construct(
        private readonly int $coaId,
        private readonly string $reason,
        private readonly ?int $branchId = null,
    ) {
        parent::__construct("Akun COA #{$coaId} tidak valid: {$reason}.");
    }

    /**
     * @return array<string, int|string|null>
     */
    public function context(): array
    {
        return ['coa_id' => $this->coaId, 'branch_id' => $this->branchId, 'reason' => $this->reason];
    }
}
