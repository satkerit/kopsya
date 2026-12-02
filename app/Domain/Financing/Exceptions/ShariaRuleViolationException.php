<?php

declare(strict_types=1);

namespace App\Domain\Financing\Exceptions;

use RuntimeException;

final class ShariaRuleViolationException extends RuntimeException
{
    /** @return array<string, string> */
    public function context(): array
    {
        return ['rule' => $this->getMessage()];
    }
}
