<?php

declare(strict_types=1);

namespace App\Domain\Financing\Akad;

use App\Domain\Accounting\Dto\JournalEntry;
use App\Domain\Accounting\Dto\JournalLine;
use App\Domain\Accounting\JournalEngineService;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Financing\Contracts\FinancingAkad;
use App\Domain\Financing\Exceptions\ShariaRuleViolationException;
use App\Domain\Financing\Models\FinancingAccount;
use App\Support\Money;
use RuntimeException;

final class MurabahahAkad implements FinancingAkad
{
    public function __construct(private readonly JournalEngineService $journalEngine) {}

    /** @param array<string, mixed> $data */
    public function validate(array $data): void
    {
        $principal = (string) ($data['principal_amount'] ?? '0');
        $margin = (string) ($data['margin_amount'] ?? '0');
        if (Money::cmp(Money::add($principal, '0', 2), '0.00') !== 1) {
            throw new ShariaRuleViolationException('Pokok Murabahah harus lebih dari 0.');
        }
        if (Money::cmp(Money::add($margin, '0', 2), '-0.01') !== 1) {
            throw new ShariaRuleViolationException('Margin Murabahah tidak valid.');
        }
    }

    /** @param array<string, mixed> $data */
    public function activate(FinancingAccount $account, array $data = []): void
    {
        // Procurement stage: Dr Persediaan Aset Murabahah 1-40-01-00, Cr Kas/Bank
        $cashCoa = $this->coaId((string) ($data['cash_coa_code'] ?? '1-10-01-00'));
        $inventoryCoa = $this->coaId('1-40-01-00');
        $receivableCoa = $this->coaId('1-20-01-00');
        $deferredMarginCoa = $this->coaId('1-20-01-99');
        $principal = Money::add((string) $account->principal_amount, '0', 2);
        $margin = Money::add((string) $account->margin_amount, '0', 2);
        $selling = Money::add($principal, $margin);

        $account->forceFill([
            'selling_price' => $selling,
            'outstanding_principal' => $principal,
            'outstanding_margin' => $margin,
        ])->save();

        $date = (string) ($data['transaction_date'] ?? now()->toDateString());
        $actor = (int) ($data['actor_id'] ?? $account->created_by);

        $this->journalEngine->post(new JournalEntry(
            'JV/FIN/'.$account->account_number.'/PROC', (int) $account->branch_id, $date, 'FINANCING_PROCUREMENT', (int) $account->id,
            'Pengadaan aset Murabahah '.$account->account_number, $actor,
            [new JournalLine($inventoryCoa, $principal, '0.00'), new JournalLine($cashCoa, '0.00', $principal)],
        ));

        $this->journalEngine->post(new JournalEntry(
            'JV/FIN/'.$account->account_number.'/AKAD', (int) $account->branch_id, $date, 'FINANCING_AKAD', (int) $account->id,
            'Akad Murabahah '.$account->account_number, $actor,
            [
                new JournalLine($receivableCoa, $selling, '0.00'),
                new JournalLine($inventoryCoa, '0.00', $principal),
                new JournalLine($deferredMarginCoa, '0.00', $margin),
            ],
        ));
    }

    private function coaId(string $code): int
    {
        $id = CoaAccount::query()->where('code', $code)->value('id');
        if ($id === null) {
            throw new RuntimeException("Akun COA [{$code}] tidak ditemukan.");
        }

        return (int) $id;
    }
}
