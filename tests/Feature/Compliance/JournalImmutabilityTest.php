<?php

declare(strict_types=1);

use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Accounting\Repositories\JournalRepository;
use App\Domain\Security\Models\Branch;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('rejects update and delete on journal_details', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    $repo = new JournalRepository;
    $h = $repo->createHeader([
        'journal_number' => 'JV/C/1', 'branch_id' => $branch->id, 'transaction_date' => '2026-06-15',
        'reference_type' => 'MANUAL', 'reference_id' => 1, 'description' => 'x',
        'total_debit' => '10.00', 'total_credit' => '10.00', 'created_by' => $user->id, 'approved_by' => null,
    ]);
    $repo->createDetails([
        ['journal_header_id' => $h, 'transaction_date' => '2026-06-15', 'coa_id' => CoaAccount::factory()->create()->id, 'debit' => '10.00', 'credit' => '0.00'],
        ['journal_header_id' => $h, 'transaction_date' => '2026-06-15', 'coa_id' => CoaAccount::factory()->create()->id, 'debit' => '0.00', 'credit' => '10.00'],
    ]);
    expect(fn () => DB::table('journal_details')->where('journal_header_id', $h)->update(['debit' => '1.00']))->toThrow(QueryException::class);
    expect(fn () => DB::table('journal_details')->where('journal_header_id', $h)->delete())->toThrow(QueryException::class);
});
