<?php

declare(strict_types=1);

namespace App\Domain\Saving;

use App\Domain\Accounting\JournalEngineService;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Accounting\RakJournalBuilder;
use App\Domain\Parameter\ParameterService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class InterBranchSavingService
{
    public function __construct(
        private readonly JournalEngineService $journalEngine,
        private readonly ParameterService $parameters,
        private readonly RakJournalBuilder $rakBuilder,
    ) {}

    /**
     * @return array{executor_journal_id: int, owner_journal_id: int}
     */
    public function post(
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
        ?int $approvedBy = null,
    ): array {
        $amount = Money::add($amount, '0', 2);
        $rakAssetCoaId = $this->resolveCoaId((string) $this->parameters->get('accounting.rak_asset_coa_id'));
        $rakLiabilityCoaId = $this->resolveCoaId((string) $this->parameters->get('accounting.rak_liability_coa_id'));

        $entries = $this->rakBuilder->build(
            executorBranchId: $executorBranchId,
            ownerBranchId: $ownerBranchId,
            amount: $amount,
            transactionDate: $transactionDate,
            executorJournalNumber: $executorJournalNumber,
            ownerJournalNumber: $ownerJournalNumber,
            referenceType: $referenceType,
            referenceId: $referenceId,
            description: $description,
            createdBy: $createdBy,
            executorCounterCoaId: $executorCounterCoaId,
            ownerCounterCoaId: $ownerCounterCoaId,
            rakAssetCoaId: $rakAssetCoaId,
            rakLiabilityCoaId: $rakLiabilityCoaId,
            approvedBy: $approvedBy,
        );

        return DB::transaction(function () use ($entries): array {
            $executorId = $this->journalEngine->post($entries['executor']);
            $ownerId = $this->journalEngine->post($entries['owner']);

            return ['executor_journal_id' => $executorId, 'owner_journal_id' => $ownerId];
        });
    }

    private function resolveCoaId(string $code): int
    {
        $id = CoaAccount::query()->where('code', $code)->value('id');

        if ($id === null) {
            throw new RuntimeException("Akun COA [{$code}] tidak ditemukan.");
        }

        return (int) $id;
    }
}
