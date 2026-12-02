<?php

declare(strict_types=1);

namespace App\Domain\Financing\Exceptions;

use RuntimeException;

final class MuqassahNotAllowedException extends RuntimeException
{
    public function __construct(private readonly int $accountId, string $message = 'Muqassah tidak diizinkan.')
    {
        parent::__construct($message);
    }

    /** @return array<string, int|string> */
    public function context(): array
    {
        return ['financing_account_id' => $this->accountId];
    }
}
