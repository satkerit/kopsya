<?php

declare(strict_types=1);

namespace App\Domain\Financing;

use App\Domain\Accounting\Dto\JournalEntry;
use App\Domain\Accounting\Dto\JournalLine;
use App\Domain\Accounting\JournalEngineService;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Financing\Enums\FinancingStatus;
use App\Domain\Financing\Exceptions\LatePaymentTazirException;
use App\Domain\Financing\Exceptions\MuqassahNotAllowedException;
use App\Domain\Financing\Models\FinancingAccount;
use App\Domain\Financing\Models\FinancingSchedule;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class FinancingInstallmentService
{
    public function __construct(private readonly JournalEngineService $journalEngine) {}

    public function payInstallment(FinancingAccount $account, int $installmentNo, string $amount, string $trxDate, string $idempotencyKey, int $actorId, string $cashCoaCode = '1-10-01-00'): int
    {
        $amount = Money::add($amount, '0', 2);
        $existing = DB::table('financing_transactions')->where('idempotency_key', $idempotencyKey)->value('id');
        if ($existing !== null) {
            return (int) $existing;
        }

        return DB::transaction(function () use ($account, $installmentNo, $amount, $trxDate, $idempotencyKey, $actorId, $cashCoaCode): int {
            $existing = DB::table('financing_transactions')->where('idempotency_key', $idempotencyKey)->value('id');
            if ($existing !== null) {
                return (int) $existing;
            }

            /** @var FinancingAccount $locked */
            $locked = FinancingAccount::query()->whereKey($account->getKey())->lockForUpdate()->firstOrFail();
            /** @var FinancingSchedule $sch */
            $sch = FinancingSchedule::query()->where('financing_account_id', $locked->id)->where('installment_no', $installmentNo)->lockForUpdate()->firstOrFail();

            $principalDue = Money::sub((string) $sch->principal_due, (string) $sch->principal_paid);
            $marginDue = Money::sub((string) $sch->margin_due, (string) $sch->margin_paid);
            $due = Money::add($principalDue, $marginDue);
            if (Money::cmp($amount, $due) !== 0) {
                throw new RuntimeException('Nominal angsuran harus sama dengan total jatuh tempo.');
            }

            $cash = $this->coaId($cashCoaCode);
            $receivable = $this->coaId('1-20-01-00');
            $deferredMargin = $this->coaId('1-20-01-99');
            $marginRevenue = $this->coaId('5-10-01-00');

            $locked->outstanding_principal = Money::sub((string) $locked->outstanding_principal, $principalDue);
            $locked->outstanding_margin = Money::sub((string) $locked->outstanding_margin, $marginDue);
            if (Money::cmp((string) $locked->outstanding_principal, '0.00') === 0 && Money::cmp((string) $locked->outstanding_margin, '0.00') === 0) {
                $locked->status = FinancingStatus::SETTLED;
            }
            $locked->save();

            $sch->principal_paid = Money::add((string) $sch->principal_paid, $principalDue);
            $sch->margin_paid = Money::add((string) $sch->margin_paid, $marginDue);
            $sch->paid_at = now();
            $sch->save();

            $trxId = $this->insertTrx($locked, $trxDate, 'INSTALLMENT', $amount, $principalDue, $marginDue, '0.00', $idempotencyKey, 'Angsuran #'.$installmentNo, $actorId);

            // PSAK 402: Dr Kas (pokok+margin), Cr Piutang Murabahah (pokok+margin),
            // lalu Dr Margin Tangguhan (margin), Cr Pendapatan Margin (margin).
            $lines = [
                new JournalLine($cash, $amount, '0.00'),
                new JournalLine($receivable, '0.00', $amount),
            ];
            if (Money::cmp($marginDue, '0.00') === 1) {
                $lines[] = new JournalLine($deferredMargin, $marginDue, '0.00', lineMemo: 'Amortisasi margin');
                $lines[] = new JournalLine($marginRevenue, '0.00', $marginDue, lineMemo: 'Pendapatan margin');
            }

            $this->journalEngine->post(new JournalEntry('JV/FIN/INST/'.$locked->account_number.'/'.$installmentNo, (int) $locked->branch_id, $trxDate, 'FINANCING_INSTALLMENT', (int) $locked->id, 'Angsuran #'.$installmentNo, $actorId, $lines));

            return $trxId;
        });
    }

    public function applyMuqassah(FinancingAccount $account, string $amount, string $trxDate, string $idempotencyKey, int $actorId): int
    {
        $amount = Money::add($amount, '0', 2);
        $existing = DB::table('financing_transactions')->where('idempotency_key', $idempotencyKey)->value('id');
        if ($existing !== null) {
            return (int) $existing;
        }

        return DB::transaction(function () use ($account, $amount, $trxDate, $idempotencyKey, $actorId): int {
            $existing = DB::table('financing_transactions')->where('idempotency_key', $idempotencyKey)->value('id');
            if ($existing !== null) {
                return (int) $existing;
            }

            /** @var FinancingAccount $locked */
            $locked = FinancingAccount::query()->whereKey($account->getKey())->lockForUpdate()->firstOrFail();
            $outMargin = Money::add((string) $locked->outstanding_margin, '0', 2);
            if (Money::cmp($amount, '0.00') !== 1 || Money::cmp($amount, $outMargin) === 1) {
                throw new MuqassahNotAllowedException((int) $locked->id, 'Nominal muqassah melebihi sisa margin tangguhan.');
            }

            $deferredMargin = $this->coaId('1-20-01-99');
            $receivable = $this->coaId('1-20-01-00');

            $locked->outstanding_margin = Money::sub($outMargin, $amount);
            $locked->save();

            $trxId = $this->insertTrx($locked, $trxDate, 'MUQASSAH', $amount, '0.00', $amount, '0.00', $idempotencyKey, 'Muqassah margin', $actorId);
            $this->journalEngine->post(new JournalEntry('JV/FIN/MUQ/'.$locked->account_number.'/'.$trxId, (int) $locked->branch_id, $trxDate, 'FINANCING_MUQASSAH', (int) $locked->id, 'Muqassah', $actorId, [
                new JournalLine($deferredMargin, $amount, '0.00'),
                new JournalLine($receivable, '0.00', $amount),
            ]));

            return $trxId;
        });
    }

    public function postTazir(FinancingAccount $account, string $amount, string $trxDate, string $idempotencyKey, int $actorId, string $cashCoaCode = '1-10-01-00'): int
    {
        $amount = Money::add($amount, '0', 2);
        if (Money::cmp($amount, '0.00') !== 1) {
            throw new LatePaymentTazirException((int) $account->id, 'Nominal ta\'zir harus > 0.');
        }
        $existing = DB::table('financing_transactions')->where('idempotency_key', $idempotencyKey)->value('id');
        if ($existing !== null) {
            return (int) $existing;
        }

        return DB::transaction(function () use ($account, $amount, $trxDate, $idempotencyKey, $actorId, $cashCoaCode): int {
            $existing = DB::table('financing_transactions')->where('idempotency_key', $idempotencyKey)->value('id');
            if ($existing !== null) {
                return (int) $existing;
            }

            $cash = $this->coaId($cashCoaCode);
            $tazirCoa = $this->coaId('9-10-01-00');
            $trxId = $this->insertTrx($account, $trxDate, 'TAZIR', $amount, '0.00', '0.00', $amount, $idempotencyKey, 'Ta\'zir keterlambatan', $actorId);
            $this->journalEngine->post(new JournalEntry('JV/FIN/TAZIR/'.$account->account_number.'/'.$trxId, (int) $account->branch_id, $trxDate, 'FINANCING_TAZIR', (int) $account->id, 'Ta\'zir', $actorId, [
                new JournalLine($cash, $amount, '0.00'),
                new JournalLine($tazirCoa, '0.00', $amount),
            ]));

            return $trxId;
        });
    }

    private function insertTrx(FinancingAccount $account, string $trxDate, string $type, string $amount, string $principal, string $margin, string $tazir, string $idempotencyKey, string $desc, int $actorId): int
    {
        return (int) DB::table('financing_transactions')->insertGetId([
            'financing_account_id' => $account->id, 'trx_date' => $trxDate, 'type' => $type,
            'amount' => $amount, 'principal_amount' => $principal, 'margin_amount' => $margin, 'tazir_amount' => $tazir,
            'idempotency_key' => $idempotencyKey, 'description' => $desc, 'created_by' => $actorId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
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
