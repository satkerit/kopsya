<?php

declare(strict_types=1);

namespace App\Domain\Saving;

use App\Domain\Accounting\Dto\JournalEntry;
use App\Domain\Accounting\Dto\JournalLine;
use App\Domain\Accounting\JournalEngineService;
use App\Domain\Parameter\ParameterService;
use App\Domain\Saving\Enums\SavingAccountStatus;
use App\Domain\Saving\Enums\SavingAkadType;
use App\Domain\Saving\Enums\SavingTransactionType;
use App\Domain\Saving\Models\SavingAccount;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class SavingTransactionService
{
    public function __construct(
        private readonly JournalEngineService $journalEngine,
        private readonly ParameterService $parameters,
    ) {}

    public function deposit(SavingAccount $account, string $amount, string $trxDate, string $idempotencyKey, string $referenceType, int $referenceId, string $description, int $createdBy): int
    {
        return $this->transact($account, SavingTransactionType::DEPOSIT, $amount, $trxDate, $idempotencyKey, $referenceType, $referenceId, $description, $createdBy);
    }

    public function withdraw(SavingAccount $account, string $amount, string $trxDate, string $idempotencyKey, string $referenceType, int $referenceId, string $description, int $createdBy): int
    {
        return $this->transact($account, SavingTransactionType::WITHDRAWAL, $amount, $trxDate, $idempotencyKey, $referenceType, $referenceId, $description, $createdBy);
    }

    private function transact(SavingAccount $account, SavingTransactionType $type, string $amount, string $trxDate, string $idempotencyKey, string $referenceType, int $referenceId, string $description, int $createdBy): int
    {
        $amount = Money::add($amount, '0', 2);
        if (Money::cmp($amount, '0.00') !== 1) {
            throw new RuntimeException('Nominal transaksi harus lebih dari 0.');
        }

        $existing = DB::table('saving_transactions')->where('idempotency_key', $idempotencyKey)->value('id');
        if ($existing !== null) {
            return (int) $existing;
        }

        return DB::transaction(function () use ($account, $type, $amount, $trxDate, $idempotencyKey, $referenceType, $referenceId, $description, $createdBy): int {
            $existing = DB::table('saving_transactions')->where('idempotency_key', $idempotencyKey)->value('id');
            if ($existing !== null) {
                return (int) $existing;
            }

            /** @var SavingAccount $locked */
            $locked = SavingAccount::query()->whereKey($account->getKey())->lockForUpdate()->firstOrFail();
            if ($locked->status !== SavingAccountStatus::ACTIVE) {
                throw new RuntimeException('Rekening tidak aktif.');
            }

            $product = $locked->product()->firstOrFail();
            $balance = Money::add((string) $locked->balance, '0', 2);

            if ($type === SavingTransactionType::DEPOSIT) {
                $newBalance = Money::add($balance, $amount);
            } else {
                $newBalance = Money::sub($balance, $amount);
                $minBalance = $product->akad_type === SavingAkadType::WADIAH
                    ? (string) $this->parameters->get('saving.min_balance_wadiah', (int) $locked->branch_id, '0.00')
                    : '0.00';
                if (Money::cmp($newBalance, $minBalance) === -1) {
                    throw new RuntimeException('Saldo tidak mencukupi batas minimum.');
                }
            }

            $locked->update(['balance' => $newBalance]);

            $trxId = (int) DB::table('saving_transactions')->insertGetId([
                'branch_id' => $locked->branch_id,
                'saving_account_id' => $locked->id,
                'trx_date' => $trxDate,
                'type' => $type->value,
                'amount' => $amount,
                'balance_after' => $newBalance,
                'idempotency_key' => $idempotencyKey,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'description' => $description,
                'created_by' => $createdBy,
                'created_at' => now(),
            ]);

            $depositCoa = (int) $product->deposit_coa_id;
            $liabilityCoa = (int) $product->liability_coa_id;
            $isDeposit = $type === SavingTransactionType::DEPOSIT;

            $this->journalEngine->post(new JournalEntry(
                journalNumber: 'JV/SAV/'.$trxDate.'/'.$trxId,
                branchId: (int) $locked->branch_id,
                transactionDate: $trxDate,
                referenceType: $referenceType,
                referenceId: $referenceId,
                description: $description,
                createdBy: $createdBy,
                lines: [
                    new JournalLine($isDeposit ? $depositCoa : $liabilityCoa, $amount, '0.00'),
                    new JournalLine($isDeposit ? $liabilityCoa : $depositCoa, '0.00', $amount),
                ],
            ));

            return $trxId;
        });
    }
}
