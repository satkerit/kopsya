<?php

declare(strict_types=1);

namespace App\Domain\Closing\Dto;

final readonly class CkpnProvisionResult
{
    /**
     * @param array<int, array{financing_account_id: int, kolektibilitas: int, dpd: int, outstanding: string, rate: string, provision_required: string, provision_existing: string, provision_incremental: string}> $details
     */
    public function __construct(
        public int $branchId,
        public int $year,
        public int $month,
        public string $totalProvisionRequired,
        public string $totalProvisionExisting,
        public string $totalProvisionIncremental,
        public int $journalId,
        public array $details,
        public bool $skipped = false,
    ) {}
}
