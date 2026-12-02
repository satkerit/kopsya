<?php

declare(strict_types=1);

namespace App\Domain\Accounting;

use App\Domain\Accounting\Dto\JournalEntry;
use App\Domain\Accounting\Dto\JournalLine;

final class RakJournalBuilder
{
    /**
     * @return array{executor: JournalEntry, owner: JournalEntry}
     */
    public function build(
        int $executorBranchId,
        int $ownerBranchId,
        string $amount,
        string $transactionDate,
        string $executorJournalNumber,
        string $ownerJournalNumber,
        string $referenceType,
        int $referenceId,
        string $description,
        int $createdBy,
        int $executorCounterCoaId,
        int $ownerCounterCoaId,
        int $rakAssetCoaId,
        int $rakLiabilityCoaId,
        ?int $approvedBy = null,
    ): array {
        $executor = new JournalEntry(
            journalNumber: $executorJournalNumber,
            branchId: $executorBranchId,
            transactionDate: $transactionDate,
            referenceType: $referenceType,
            referenceId: $referenceId,
            description: $description,
            createdBy: $createdBy,
            approvedBy: $approvedBy,
            lines: [
                new JournalLine($executorCounterCoaId, $amount, '0.00'),
                new JournalLine($rakLiabilityCoaId, '0.00', $amount, 'RAK_BRANCH', $ownerBranchId),
            ],
        );

        $owner = new JournalEntry(
            journalNumber: $ownerJournalNumber,
            branchId: $ownerBranchId,
            transactionDate: $transactionDate,
            referenceType: $referenceType,
            referenceId: $referenceId,
            description: $description,
            createdBy: $createdBy,
            approvedBy: $approvedBy,
            lines: [
                new JournalLine($rakAssetCoaId, $amount, '0.00', 'RAK_BRANCH', $executorBranchId),
                new JournalLine($ownerCounterCoaId, '0.00', $amount),
            ],
        );

        return ['executor' => $executor, 'owner' => $owner];
    }
}
