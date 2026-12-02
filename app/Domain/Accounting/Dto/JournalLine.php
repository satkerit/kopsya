<?php

declare(strict_types=1);

namespace App\Domain\Accounting\Dto;

final readonly class JournalLine
{
    public function __construct(
        public int $coaId,
        public string $debit,
        public string $credit,
        public ?string $subLedgerType = null,
        public ?int $subLedgerId = null,
        public ?string $lineMemo = null,
    ) {}
}
