<?php

declare(strict_types=1);

namespace App\Domain\Closing\Dto;

final readonly class ProfitDistributionResult
{
    public function __construct(
        public string $grossAmount,
        public string $taxAmount,
        public string $netAmount,
        public bool $skipped = false,
    ) {}
}
