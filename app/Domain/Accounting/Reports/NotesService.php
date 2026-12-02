<?php

declare(strict_types=1);

namespace App\Domain\Accounting\Reports;

use Illuminate\Support\Facades\DB;

final class NotesService
{
    /** @return array<string, mixed> */
    public function generate(?int $branchId = null): array
    {
        $coaCount = DB::table('coa_accounts')->where('is_header', false)->count();
        $journalCount = DB::table('journal_headers')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->count();

        return [
            'notes' => [
                'Kebijakan: PSAK syariah, jurnal immutable, koreksi via reversal.',
                'Kas/arus kas: klasifikasi operasional/investasi/pendanaan adalah estimasi dari mutasi kategori COA.',
                'Data: COA aktif='.$coaCount.', jurnal='.$journalCount.($branchId ? ', cabang='.$branchId : ', konsolidasi').'.',
            ],
        ];
    }
}
