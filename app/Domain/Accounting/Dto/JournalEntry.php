<?php

declare(strict_types=1);

namespace App\Domain\Accounting\Dto;

final readonly class JournalEntry
{
    /**
     * @param  list<JournalLine>  $lines
     */
    public function __construct(
        public string $journalNumber,
        public int $branchId,
        public string $transactionDate,
        public string $referenceType,
        public int $referenceId,
        public string $description,
        public int $createdBy,
        public array $lines,
        public ?int $approvedBy = null,
    ) {}
}
