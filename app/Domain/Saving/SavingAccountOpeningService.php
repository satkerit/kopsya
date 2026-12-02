<?php

declare(strict_types=1);

namespace App\Domain\Saving;

use App\Domain\Accounting\Dto\JournalEntry;
use App\Domain\Accounting\Dto\JournalLine;
use App\Domain\Accounting\JournalEngineService;
use App\Domain\Saving\Enums\SavingAccountStatus;
use App\Domain\Saving\Models\SavingAccount;
use App\Domain\Saving\Models\SavingProduct;
use App\Domain\Security\Models\Branch;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class SavingAccountOpeningService
{
    public function __construct(private readonly JournalEngineService $journalEngine) {}

    /**
     * @return array{account: SavingAccount, bilyet_number: ?string}
     */
    public function open(
        int $branchId,
        int $memberId,
        int $productId,
        string $initialDeposit,
        int $actorId,
        ?int $termMonths = null,
        ?string $aroMode = null,
    ): array {
        $initialDeposit = Money::add($initialDeposit, '0', 2);
        if (Money::cmp($initialDeposit, '0.00') === -1) {
            throw new RuntimeException('Setoran awal tidak boleh negatif.');
        }

        return DB::transaction(function () use ($branchId, $memberId, $productId, $initialDeposit, $actorId, $termMonths, $aroMode): array {
            $branch = Branch::query()->findOrFail($branchId, ['id', 'branch_numeric_code']);
            SavingProduct::query()->where('is_active', true)->findOrFail($productId);

            $branchCode = str_pad((string) preg_replace('/\D+/', '', (string) ($branch->branch_numeric_code ?? '000')), 3, '0', STR_PAD_LEFT);
            $accountNumber = $this->generateAccountNumber($branchCode);
            $isDeposito = $termMonths !== null;
            $maturityDate = $isDeposito ? now()->addMonthsNoOverflow($termMonths)->toDateString() : null;
            $bilyetNumber = $isDeposito ? $this->generateBilyetNumber($branchCode) : null;

            $account = SavingAccount::query()->create([
                'branch_id' => $branchId,
                'member_id' => $memberId,
                'saving_product_id' => $productId,
                'account_number' => $accountNumber,
                'balance' => '0.00',
                'status' => SavingAccountStatus::INACTIVE,
                'approval_status' => 'PENDING_APPROVAL',
                'initial_deposit_amount' => $initialDeposit,
                'opened_at' => now(),
                'term_months' => $termMonths,
                'maturity_date' => $maturityDate,
                'bilyet_number' => $bilyetNumber,
                'aro_mode' => $isDeposito ? ($aroMode ?: 'NON_ARO') : null,
                'opened_by' => $actorId,
            ]);

            return ['account' => $account->fresh(), 'bilyet_number' => $bilyetNumber];
        });
    }

    public function approve(SavingAccount $account, int $approverId): SavingAccount
    {
        if (($account->approval_status ?? 'APPROVED') !== 'PENDING_APPROVAL') {
            throw new RuntimeException('Pengajuan rekening ini sudah diproses.');
        }

        $makerId = (int) ($account->opened_by ?? 0);
        if ($makerId === $approverId) {
            throw new RuntimeException('Maker tidak boleh menyetujui pembukaan rekening sendiri.');
        }

        return DB::transaction(function () use ($account, $approverId): SavingAccount {
            $locked = SavingAccount::query()->whereKey($account->id)->lockForUpdate()->firstOrFail();
            if (($locked->approval_status ?? '') !== 'PENDING_APPROVAL') {
                throw new RuntimeException('Pengajuan rekening ini sudah diproses.');
            }

            $initialDeposit = Money::add((string) ($locked->initial_deposit_amount ?? '0'), '0', 2);
            $locked->update([
                'approval_status' => 'APPROVED',
                'approved_by' => $approverId,
                'approved_at' => now(),
                'rejection_reason' => null,
                'status' => SavingAccountStatus::ACTIVE,
                'balance' => $initialDeposit,
            ]);

            if (Money::cmp($initialDeposit, '0.00') === 1) {
                $product = SavingProduct::query()->findOrFail($locked->saving_product_id);
                DB::table('saving_transactions')->insert([
                    'branch_id' => $locked->branch_id,
                    'saving_account_id' => $locked->id,
                    'trx_date' => now()->toDateString(),
                    'type' => 'DEPOSIT',
                    'amount' => $initialDeposit,
                    'balance_after' => $initialDeposit,
                    'idempotency_key' => 'OPEN-APPROVED-'.$locked->id,
                    'reference_type' => 'SAVING_OPENING',
                    'reference_id' => $locked->id,
                    'description' => 'Setoran awal pembukaan rekening '.$locked->account_number,
                    'created_by' => $approverId,
                    'created_at' => now(),
                ]);

                $this->journalEngine->post(new JournalEntry(
                    journalNumber: 'JV/SAV/OPEN/'.$locked->id,
                    branchId: (int) $locked->branch_id,
                    transactionDate: now()->toDateString(),
                    referenceType: 'SAVING_OPENING',
                    referenceId: (int) $locked->id,
                    description: 'Setoran awal pembukaan rekening '.$locked->account_number,
                    createdBy: $approverId,
                    lines: [
                        new JournalLine((int) $product->deposit_coa_id, $initialDeposit, '0.00'),
                        new JournalLine((int) $product->liability_coa_id, '0.00', $initialDeposit),
                    ],
                ));
            }

            return $locked->fresh();
        });
    }

    public function reject(SavingAccount $account, int $approverId, string $reason): SavingAccount
    {
        if (($account->approval_status ?? 'APPROVED') !== 'PENDING_APPROVAL') {
            throw new RuntimeException('Pengajuan rekening ini sudah diproses.');
        }
        $makerId = (int) ($account->opened_by ?? 0);
        if ($makerId === $approverId) {
            throw new RuntimeException('Maker tidak boleh memproses pengajuan sendiri.');
        }
        $reason = trim($reason);
        if ($reason === '') {
            throw new RuntimeException('Alasan penolakan wajib diisi.');
        }

        $account->update([
            'approval_status' => 'REJECTED',
            'approved_by' => $approverId,
            'approved_at' => now(),
            'rejection_reason' => $reason,
            'status' => SavingAccountStatus::INACTIVE,
        ]);

        return $account->fresh();
    }

    private function generateAccountNumber(string $branchCode): string
    {
        for ($i = 0; $i < 30; $i++) {
            $number = 'SA'.$branchCode.str_pad((string) random_int(0, 9999999), 7, '0', STR_PAD_LEFT);
            if (! SavingAccount::query()->where('account_number', $number)->exists()) {
                return $number;
            }
        }

        throw new RuntimeException('Gagal menghasilkan nomor rekening unik.');
    }

    private function generateBilyetNumber(string $branchCode): string
    {
        $prefix = 'BLY'.$branchCode.now()->format('ym');
        for ($i = 0; $i < 30; $i++) {
            $number = $prefix.str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
            if (! SavingAccount::query()->where('bilyet_number', $number)->exists()) {
                return $number;
            }
        }

        throw new RuntimeException('Gagal menghasilkan nomor bilyet unik.');
    }
}
