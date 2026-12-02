<?php

declare(strict_types=1);

namespace App\Domain\Member;

use App\Domain\Accounting\Dto\JournalEntry;
use App\Domain\Accounting\Dto\JournalLine;
use App\Domain\Accounting\JournalEngineService;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Member\Enums\MemberStatus;
use App\Domain\Member\Models\Member;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class MembershipService
{
    public function __construct(private readonly JournalEngineService $journalEngine) {}

    /**
     * @return array{pokok_journal_id: int, wajib_journal_id: int}
     */
    public function activate(
        Member $member,
        string $simpananPokok,
        string $simpananWajib,
        string $transactionDate,
        int $actorId,
        string $cashCoaCode = '1-10-01-00',
    ): array {
        if ($member->status === MemberStatus::ANGGOTA_PENUH) {
            throw new RuntimeException('Anggota sudah aktif.');
        }

        $pokok = Money::add($simpananPokok, '0', 2);
        $wajib = Money::add($simpananWajib, '0', 2);
        $cashId = $this->coaId($cashCoaCode);
        $pokokCoaId = $this->coaId('4-10-01-00');
        $wajibCoaId = $this->coaId('4-10-02-00');

        return DB::transaction(function () use ($member, $pokok, $wajib, $transactionDate, $actorId, $cashId, $pokokCoaId, $wajibCoaId): array {
            $member->update(['status' => MemberStatus::ANGGOTA_PENUH, 'approved_by' => $actorId]);

            $pokokJournal = $this->journalEngine->post(new JournalEntry(
                journalNumber: 'JV/MBR/'.$member->cif.'/POKOK',
                branchId: (int) $member->branch_id,
                transactionDate: $transactionDate,
                referenceType: 'MEMBER_ACTIVATION',
                referenceId: (int) $member->id,
                description: 'Simpanan Pokok anggota '.$member->cif,
                createdBy: (int) $member->created_by,
                approvedBy: $actorId !== (int) $member->created_by ? $actorId : null,
                lines: [
                    new JournalLine($cashId, $pokok, '0.00'),
                    new JournalLine($pokokCoaId, '0.00', $pokok),
                ],
            ));

            $wajibJournal = $this->journalEngine->post(new JournalEntry(
                journalNumber: 'JV/MBR/'.$member->cif.'/WAJIB',
                branchId: (int) $member->branch_id,
                transactionDate: $transactionDate,
                referenceType: 'MEMBER_ACTIVATION',
                referenceId: (int) $member->id,
                description: 'Simpanan Wajib anggota '.$member->cif,
                createdBy: (int) $member->created_by,
                approvedBy: $actorId !== (int) $member->created_by ? $actorId : null,
                lines: [
                    new JournalLine($cashId, $wajib, '0.00'),
                    new JournalLine($wajibCoaId, '0.00', $wajib),
                ],
            ));

            return ['pokok_journal_id' => $pokokJournal, 'wajib_journal_id' => $wajibJournal];
        });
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
