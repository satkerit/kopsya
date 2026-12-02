<?php

declare(strict_types=1);

namespace App\Domain\Accounting\Dto;

final readonly class ReportLine
{
    public function __construct(
        public string $code,
        public string $name,
        public string $amount,
        public int $level = 0,
        public bool $isBold = false,
        public ?string $section = null,
    ) {}
}
