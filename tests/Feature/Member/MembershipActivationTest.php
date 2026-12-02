<?php

declare(strict_types=1);

use App\Domain\Accounting\Enums\CoaCategory;
use App\Domain\Accounting\Enums\NormalBalance;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Closing\Models\AccountingPeriod;
use App\Domain\Member\CifService;
use App\Domain\Member\Enums\MemberStatus;
use App\Domain\Member\MembershipService;
use App\Domain\Member\Models\Member;
use App\Domain\Security\Models\Branch;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('activates a member and creates two equity journals', function (): void {
    $branch = Branch::factory()->create();
    $maker = User::factory()->create();
    $approver = User::factory()->create();
    AccountingPeriod::factory()->create(['branch_id' => $branch->id, 'business_date' => '2026-06-15']);

    CoaAccount::factory()->create(['code' => '1-10-01-00', 'name' => 'Kas']);
    CoaAccount::factory()->create(['code' => '4-10-01-00', 'name' => 'Simpanan Pokok', 'category' => CoaCategory::EQUITY, 'normal_balance' => NormalBalance::CREDIT]);
    CoaAccount::factory()->create(['code' => '4-10-02-00', 'name' => 'Simpanan Wajib', 'category' => CoaCategory::EQUITY, 'normal_balance' => NormalBalance::CREDIT]);

    $member = Member::factory()->create(['branch_id' => $branch->id, 'created_by' => $maker->id, 'status' => MemberStatus::CALON_ANGGOTA]);

    $result = app(MembershipService::class)->activate($member, '100000.00', '25000.00', '2026-06-15', $approver->id);

    expect($result)->toHaveKeys(['pokok_journal_id', 'wajib_journal_id'])
        ->and($member->fresh()->status)->toBe(MemberStatus::ANGGOTA_PENUH)
        ->and(DB::table('journal_headers')->count())->toBe(2);
});

it('rejects duplicate CIF or NIK at database level', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    $nik = '3201010101010001';

    Member::factory()->create(['branch_id' => $branch->id, 'cif' => '123456', 'nik' => $nik, 'nik_hash' => CifService::nikHash($nik), 'created_by' => $user->id]);

    expect(fn () => Member::factory()->create(['branch_id' => $branch->id, 'cif' => '123456', 'nik' => '3201010101010002', 'nik_hash' => CifService::nikHash('3201010101010002'), 'created_by' => $user->id]))
        ->toThrow(QueryException::class);

    expect(fn () => Member::factory()->create(['branch_id' => $branch->id, 'cif' => '654321', 'nik' => $nik, 'nik_hash' => CifService::nikHash($nik), 'created_by' => $user->id]))
        ->toThrow(QueryException::class);
});
