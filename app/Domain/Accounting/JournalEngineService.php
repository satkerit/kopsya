<?php

declare(strict_types=1);

namespace App\Domain\Accounting;

use App\Domain\Accounting\Dto\JournalEntry;
use App\Domain\Accounting\Dto\JournalLine;
use App\Domain\Accounting\Exceptions\ClosedPeriodException;
use App\Domain\Accounting\Exceptions\InvalidCoaAccountException;
use App\Domain\Accounting\Exceptions\UnbalancedJournalException;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Accounting\Repositories\JournalRepository;
use App\Domain\Closing\Enums\AccountingPeriodStatus;
use App\Domain\Closing\Models\AccountingPeriod;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class JournalEngineService
{
    public function __construct(private readonly JournalRepository $repository) {}

    public function post(JournalEntry $entry): int
    {
        $this->assertPeriodOpen($entry->branchId, $entry->transactionDate);

        return DB::transaction(fn (): int => $this->postInsideTransaction($entry));
    }

    public function reverseJournal(int $journalId, string $reason, int $makerId, int $approverId): int
    {
        if ($makerId === $approverId) {
            throw new RuntimeException('Maker dan approver reversal tidak boleh sama.');
        }

        $header = $this->repository->findHeaderById($journalId);
        if ($header === null) {
            throw new RuntimeException("Jurnal #{$journalId} tidak ditemukan.");
        }

        if ((bool) $header->is_reversed) {
            throw new RuntimeException("Jurnal #{$journalId} sudah dibalik.");
        }

        $transactionDate = (string) $header->transaction_date;
        $this->assertPeriodOpen((int) $header->branch_id, $transactionDate);

        $details = $this->repository->detailsFor($journalId, $transactionDate);

        $lines = [];
        foreach ($details as $detail) {
            $lines[] = new JournalLine(
                coaId: (int) $detail->coa_id,
                debit: (string) $detail->credit,
                credit: (string) $detail->debit,
                subLedgerType: $detail->sub_ledger_type !== null ? (string) $detail->sub_ledger_type : null,
                subLedgerId: $detail->sub_ledger_id !== null ? (int) $detail->sub_ledger_id : null,
                lineMemo: $detail->line_memo !== null ? (string) $detail->line_memo : 'Reversal',
            );
        }

        $entry = new JournalEntry(
            journalNumber: 'REV/'.(string) $header->journal_number,
            branchId: (int) $header->branch_id,
            transactionDate: $transactionDate,
            referenceType: 'JOURNAL_REVERSAL',
            referenceId: $journalId,
            description: 'Reversal: '.$reason,
            createdBy: $makerId,
            lines: $lines,
            approvedBy: $approverId,
        );

        return DB::transaction(function () use ($entry, $journalId, $transactionDate): int {
            $reversalId = $this->postInsideTransaction($entry);
            $this->repository->markReversed($journalId, $transactionDate, $reversalId);

            return $reversalId;
        });
    }

    private function assertPeriodOpen(int $branchId, string $transactionDate): void
    {
        $period = AccountingPeriod::query()
            ->where('branch_id', $branchId)
            ->whereDate('business_date', $transactionDate)
            ->first();

        if ($period === null) {
            throw new ClosedPeriodException($branchId, $transactionDate, 'MISSING');
        }

        // Hanya periode CLOSED yang menolak posting (AGENTS.md §3.C.3); status
        // CLOSING_IN_PROGRESS tetap mengizinkan posting internal pipeline.
        if ($period->status === AccountingPeriodStatus::CLOSED) {
            throw new ClosedPeriodException($branchId, $transactionDate, $period->status->value);
        }
    }

    /**
     * @return array{0: string, 1: string, 2: list<array{coa_id:int, debit:string, credit:string, sub_ledger_type:?string, sub_ledger_id:?int, line_memo:?string}>}
     */
    private function validateAndNormalize(JournalEntry $entry): array
    {
        if ($entry->lines === []) {
            throw new UnbalancedJournalException($entry->branchId, '0.00', '0.00');
        }

        $coaIds = array_values(array_unique(array_map(static fn (JournalLine $l): int => $l->coaId, $entry->lines)));
        $accounts = CoaAccount::query()->whereIn('id', $coaIds)->get()->keyBy('id');

        $totalDebit = '0.00';
        $totalCredit = '0.00';
        $normalized = [];

        foreach ($entry->lines as $line) {
            $account = $accounts->get($line->coaId);
            if ($account === null) {
                throw new InvalidCoaAccountException($line->coaId, 'akun tidak ditemukan', $entry->branchId);
            }
            if ($account->is_header) {
                throw new InvalidCoaAccountException($line->coaId, 'akun header tidak boleh diposting', $entry->branchId);
            }

            $debit = Money::add($line->debit, '0', 2);
            $credit = Money::add($line->credit, '0', 2);
            $debitPositive = Money::cmp($debit, '0.00') === 1;
            $creditPositive = Money::cmp($credit, '0.00') === 1;

            if ($debitPositive === $creditPositive) {
                throw new UnbalancedJournalException($entry->branchId, $debit, $credit);
            }

            $totalDebit = Money::add($totalDebit, $debit);
            $totalCredit = Money::add($totalCredit, $credit);

            $normalized[] = [
                'coa_id' => $line->coaId,
                'debit' => $debit,
                'credit' => $credit,
                'sub_ledger_type' => $line->subLedgerType,
                'sub_ledger_id' => $line->subLedgerId,
                'line_memo' => $line->lineMemo,
            ];
        }

        if (Money::cmp($totalDebit, $totalCredit) !== 0 || Money::cmp($totalDebit, '0.00') !== 1) {
            throw new UnbalancedJournalException($entry->branchId, $totalDebit, $totalCredit);
        }

        return [$totalDebit, $totalCredit, $normalized];
    }

    private function postInsideTransaction(JournalEntry $entry): int
    {
        [$totalDebit, $totalCredit, $normalizedLines] = $this->validateAndNormalize($entry);

        $headerId = $this->repository->createHeader([
            'journal_number' => $entry->journalNumber,
            'branch_id' => $entry->branchId,
            'transaction_date' => $entry->transactionDate,
            'reference_type' => $entry->referenceType,
            'reference_id' => $entry->referenceId,
            'description' => $entry->description,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'created_by' => $entry->createdBy,
            'approved_by' => $entry->approvedBy,
        ]);

        $lines = [];
        foreach ($normalizedLines as $line) {
            $lines[] = [
                'journal_header_id' => $headerId,
                'transaction_date' => $entry->transactionDate,
                'coa_id' => $line['coa_id'],
                'sub_ledger_type' => $line['sub_ledger_type'],
                'sub_ledger_id' => $line['sub_ledger_id'],
                'debit' => $line['debit'],
                'credit' => $line['credit'],
                'line_memo' => $line['line_memo'],
            ];
        }

        $this->repository->createDetails($lines);

        return $headerId;
    }
}
