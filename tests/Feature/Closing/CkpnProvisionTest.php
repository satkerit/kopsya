<?php

declare(strict_types=1);

use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Closing\CkpnProvisionService;
use App\Domain\Closing\Models\AccountingPeriod;
use App\Domain\Parameter\Enums\ParameterDataType;
use App\Domain\Parameter\Models\SystemParameter;
use App\Domain\Security\Models\Branch;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->branch = Branch::factory()->create();
    $this->supervisor = User::factory()->create();

    // Create COA accounts
    $this->expenseCoa = CoaAccount::factory()->create(['code' => '6-30-01-00', 'name' => 'Beban Pembentukan CKPN', 'is_header' => false]);
    $this->provisionCoa = CoaAccount::factory()->create(['code' => '1-39-01-00', 'name' => 'CKPN', 'is_header' => false]);

    // Create accounting period
    AccountingPeriod::factory()->create([
        'branch_id' => $this->branch->getKey(),
        'business_date' => '2026-06-30',
    ]);

    // Create CKPN parameters
    SystemParameter::factory()->create([
        'param_key' => 'financing.dpd_kol_1_max',
        'data_type' => ParameterDataType::INTEGER,
        'current_value' => '0',
    ]);
    SystemParameter::factory()->create([
        'param_key' => 'financing.dpd_kol_2_max',
        'data_type' => ParameterDataType::INTEGER,
        'current_value' => '90',
    ]);
    SystemParameter::factory()->create([
        'param_key' => 'financing.dpd_kol_3_max',
        'data_type' => ParameterDataType::INTEGER,
        'current_value' => '180',
    ]);
    SystemParameter::factory()->create([
        'param_key' => 'financing.ckpn_rate_kol_1',
        'data_type' => ParameterDataType::DECIMAL,
        'current_value' => '1.00',
    ]);
    SystemParameter::factory()->create([
        'param_key' => 'financing.ckpn_rate_kol_2',
        'data_type' => ParameterDataType::DECIMAL,
        'current_value' => '5.00',
    ]);
    SystemParameter::factory()->create([
        'param_key' => 'financing.ckpn_rate_kol_3',
        'data_type' => ParameterDataType::DECIMAL,
        'current_value' => '15.00',
    ]);
    SystemParameter::factory()->create([
        'param_key' => 'financing.ckpn_rate_kol_4',
        'data_type' => ParameterDataType::DECIMAL,
        'current_value' => '50.00',
    ]);

    // Create financing product
    DB::table('financing_products')->insert([
        'code' => 'MRB01',
        'name' => 'Murabahah Umum',
        'akad_type' => 'MURABAHAH',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->productId = DB::getPdo()->lastInsertId();
});

it('calculates CKPN for Kol 1 (Lancar) with 1% provision', function (): void {
    // Create member
    $memberId = DB::table('members')->insertGetId([
        'branch_id' => $this->branch->getKey(),
        'cif' => 'CIF001',
        'nik' => '1234567890',
        'nik_hash' => hash('sha256', '1234567890'),
        'name' => 'Test Member',
        'status' => 'ANGGOTA_PENUH',
        'created_by' => $this->supervisor->getKey(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Create financing account with no overdue
    $accountId = DB::table('financing_accounts')->insertGetId([
        'branch_id' => $this->branch->getKey(),
        'member_id' => $memberId,
        'financing_product_id' => $this->productId,
        'account_number' => 'FIN001',
        'akad_type' => 'MURABAHAH',
        'status' => 'ACTIVE',
        'principal_amount' => '10000000.00',
        'margin_amount' => '2000000.00',
        'selling_price' => '12000000.00',
        'outstanding_principal' => '10000000.00',
        'outstanding_margin' => '2000000.00',
        'tenor_months' => 12,
        'created_by' => $this->supervisor->getKey(),
        'disbursed_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Create schedule with future due date (DPD = 0, Kol 1)
    DB::table('financing_schedules')->insert([
        'financing_account_id' => $accountId,
        'installment_no' => 1,
        'due_date' => now()->addDays(10)->format('Y-m-d'),
        'principal_due' => '1000000.00',
        'margin_due' => '200000.00',
        'principal_paid' => '0.00',
        'margin_paid' => '0.00',
    ]);

    $service = app(CkpnProvisionService::class);
    $result = $service->calculateAndPostCkpn(2026, 6, $this->branch->getKey(), $this->supervisor->getKey());

    expect($result->skipped)->toBeFalse()
        ->and($result->totalProvisionRequired)->toBe('120000.00') // (10M + 2M) * 1%
        ->and($result->totalProvisionExisting)->toBe('0.00')
        ->and($result->totalProvisionIncremental)->toBe('120000.00')
        ->and($result->details)->toHaveCount(1)
        ->and($result->details[0]['kolektibilitas'])->toBe(1)
        ->and($result->details[0]['dpd'])->toBe(0)
        ->and($result->details[0]['rate'])->toBe('1.00');

    // Verify journal posted
    $journal = DB::table('journal_headers')->where('id', $result->journalId)->first();
    expect($journal)->not->toBeNull()
        ->and((string) $journal->total_debit)->toBe('120000.00')
        ->and((string) $journal->total_credit)->toBe('120000.00');
});

it('calculates CKPN for Kol 2 (Kurang Lancar) with 5% provision', function (): void {
    $memberId = DB::table('members')->insertGetId([
        'branch_id' => $this->branch->getKey(),
        'cif' => 'CIF002',
        'nik' => '1234567891',
        'nik_hash' => hash('sha256', '1234567891'),
        'name' => 'Test Member 2',
        'status' => 'ANGGOTA_PENUH',
        'created_by' => $this->supervisor->getKey(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $accountId = DB::table('financing_accounts')->insertGetId([
        'branch_id' => $this->branch->getKey(),
        'member_id' => $memberId,
        'financing_product_id' => $this->productId,
        'account_number' => 'FIN002',
        'akad_type' => 'MURABAHAH',
        'status' => 'ACTIVE',
        'principal_amount' => '5000000.00',
        'margin_amount' => '1000000.00',
        'selling_price' => '6000000.00',
        'outstanding_principal' => '5000000.00',
        'outstanding_margin' => '1000000.00',
        'tenor_months' => 12,
        'created_by' => $this->supervisor->getKey(),
        'disbursed_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Create schedule with 45 days overdue (DPD = 45, Kol 2)
    DB::table('financing_schedules')->insert([
        'financing_account_id' => $accountId,
        'installment_no' => 1,
        'due_date' => now()->subDays(45)->format('Y-m-d'),
        'principal_due' => '500000.00',
        'margin_due' => '100000.00',
        'principal_paid' => '0.00',
        'margin_paid' => '0.00',
    ]);

    $service = app(CkpnProvisionService::class);
    $result = $service->calculateAndPostCkpn(2026, 6, $this->branch->getKey(), $this->supervisor->getKey());

    expect($result->totalProvisionRequired)->toBe('300000.00') // (5M + 1M) * 5%
        ->and($result->details[0]['kolektibilitas'])->toBe(2)
        ->and($result->details[0]['dpd'])->toBe(45)
        ->and($result->details[0]['rate'])->toBe('5.00');
});

it('calculates CKPN for Kol 3 (Diragukan) with 15% provision', function (): void {
    $memberId = DB::table('members')->insertGetId([
        'branch_id' => $this->branch->getKey(),
        'cif' => 'CIF003',
        'nik' => '1234567892',
        'nik_hash' => hash('sha256', '1234567892'),
        'name' => 'Test Member 3',
        'status' => 'ANGGOTA_PENUH',
        'created_by' => $this->supervisor->getKey(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $accountId = DB::table('financing_accounts')->insertGetId([
        'branch_id' => $this->branch->getKey(),
        'member_id' => $memberId,
        'financing_product_id' => $this->productId,
        'account_number' => 'FIN003',
        'akad_type' => 'MURABAHAH',
        'status' => 'ACTIVE',
        'principal_amount' => '8000000.00',
        'margin_amount' => '2000000.00',
        'selling_price' => '10000000.00',
        'outstanding_principal' => '8000000.00',
        'outstanding_margin' => '2000000.00',
        'tenor_months' => 12,
        'created_by' => $this->supervisor->getKey(),
        'disbursed_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Create schedule with 150 days overdue (DPD = 150, Kol 3)
    DB::table('financing_schedules')->insert([
        'financing_account_id' => $accountId,
        'installment_no' => 1,
        'due_date' => now()->subDays(150)->format('Y-m-d'),
        'principal_due' => '800000.00',
        'margin_due' => '200000.00',
        'principal_paid' => '0.00',
        'margin_paid' => '0.00',
    ]);

    $service = app(CkpnProvisionService::class);
    $result = $service->calculateAndPostCkpn(2026, 6, $this->branch->getKey(), $this->supervisor->getKey());

    expect($result->totalProvisionRequired)->toBe('1500000.00') // (8M + 2M) * 15%
        ->and($result->details[0]['kolektibilitas'])->toBe(3)
        ->and($result->details[0]['dpd'])->toBe(150)
        ->and($result->details[0]['rate'])->toBe('15.00');
});

it('calculates CKPN for Kol 4 (Macet) with 50% provision', function (): void {
    $memberId = DB::table('members')->insertGetId([
        'branch_id' => $this->branch->getKey(),
        'cif' => 'CIF004',
        'nik' => '1234567893',
        'nik_hash' => hash('sha256', '1234567893'),
        'name' => 'Test Member 4',
        'status' => 'ANGGOTA_PENUH',
        'created_by' => $this->supervisor->getKey(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $accountId = DB::table('financing_accounts')->insertGetId([
        'branch_id' => $this->branch->getKey(),
        'member_id' => $memberId,
        'financing_product_id' => $this->productId,
        'account_number' => 'FIN004',
        'akad_type' => 'MURABAHAH',
        'status' => 'ACTIVE',
        'principal_amount' => '6000000.00',
        'margin_amount' => '1000000.00',
        'selling_price' => '7000000.00',
        'outstanding_principal' => '6000000.00',
        'outstanding_margin' => '1000000.00',
        'tenor_months' => 12,
        'created_by' => $this->supervisor->getKey(),
        'disbursed_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Create schedule with 200 days overdue (DPD = 200, Kol 4)
    DB::table('financing_schedules')->insert([
        'financing_account_id' => $accountId,
        'installment_no' => 1,
        'due_date' => now()->subDays(200)->format('Y-m-d'),
        'principal_due' => '600000.00',
        'margin_due' => '100000.00',
        'principal_paid' => '0.00',
        'margin_paid' => '0.00',
    ]);

    $service = app(CkpnProvisionService::class);
    $result = $service->calculateAndPostCkpn(2026, 6, $this->branch->getKey(), $this->supervisor->getKey());

    expect($result->totalProvisionRequired)->toBe('3500000.00') // (6M + 1M) * 50%
        ->and($result->details[0]['kolektibilitas'])->toBe(4)
        ->and($result->details[0]['dpd'])->toBe(200)
        ->and($result->details[0]['rate'])->toBe('50.00');
});

it('prevents duplicate provision posting (idempotency)', function (): void {
    $memberId = DB::table('members')->insertGetId([
        'branch_id' => $this->branch->getKey(),
        'cif' => 'CIF005',
        'nik' => '1234567894',
        'nik_hash' => hash('sha256', '1234567894'),
        'name' => 'Test Member 5',
        'status' => 'ANGGOTA_PENUH',
        'created_by' => $this->supervisor->getKey(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $accountId = DB::table('financing_accounts')->insertGetId([
        'branch_id' => $this->branch->getKey(),
        'member_id' => $memberId,
        'financing_product_id' => $this->productId,
        'account_number' => 'FIN005',
        'akad_type' => 'MURABAHAH',
        'status' => 'ACTIVE',
        'principal_amount' => '10000000.00',
        'margin_amount' => '2000000.00',
        'selling_price' => '12000000.00',
        'outstanding_principal' => '10000000.00',
        'outstanding_margin' => '2000000.00',
        'tenor_months' => 12,
        'created_by' => $this->supervisor->getKey(),
        'disbursed_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('financing_schedules')->insert([
        'financing_account_id' => $accountId,
        'installment_no' => 1,
        'due_date' => now()->addDays(10)->format('Y-m-d'),
        'principal_due' => '1000000.00',
        'margin_due' => '200000.00',
        'principal_paid' => '0.00',
        'margin_paid' => '0.00',
    ]);

    $service = app(CkpnProvisionService::class);

    // First run
    $result1 = $service->calculateAndPostCkpn(2026, 6, $this->branch->getKey(), $this->supervisor->getKey());
    expect($result1->skipped)->toBeFalse();

    // Second run - should be skipped
    $result2 = $service->calculateAndPostCkpn(2026, 6, $this->branch->getKey(), $this->supervisor->getKey());
    expect($result2->skipped)->toBeTrue()
        ->and($result2->journalId)->toBe($result1->journalId);

    // Verify only one journal exists
    $journalCount = DB::table('journal_headers')
        ->where('branch_id', $this->branch->getKey())
        ->where('reference_type', 'CKPN_PROVISION')
        ->count();
    expect($journalCount)->toBe(1);
});

it('calculates incremental provision correctly', function (): void {
    $memberId = DB::table('members')->insertGetId([
        'branch_id' => $this->branch->getKey(),
        'cif' => 'CIF006',
        'nik' => '1234567895',
        'nik_hash' => hash('sha256', '1234567895'),
        'name' => 'Test Member 6',
        'status' => 'ANGGOTA_PENUH',
        'created_by' => $this->supervisor->getKey(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $accountId = DB::table('financing_accounts')->insertGetId([
        'branch_id' => $this->branch->getKey(),
        'member_id' => $memberId,
        'financing_product_id' => $this->productId,
        'account_number' => 'FIN006',
        'akad_type' => 'MURABAHAH',
        'status' => 'ACTIVE',
        'principal_amount' => '10000000.00',
        'margin_amount' => '0.00',
        'selling_price' => '10000000.00',
        'outstanding_principal' => '10000000.00',
        'outstanding_margin' => '0.00',
        'tenor_months' => 12,
        'created_by' => $this->supervisor->getKey(),
        'disbursed_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('financing_schedules')->insert([
        'financing_account_id' => $accountId,
        'installment_no' => 1,
        'due_date' => now()->addDays(10)->format('Y-m-d'),
        'principal_due' => '1000000.00',
        'margin_due' => '0.00',
        'principal_paid' => '0.00',
        'margin_paid' => '0.00',
    ]);

    // Create existing provision journal manually (50,000 existing)
    $headerId = DB::table('journal_headers')->insertGetId([
        'journal_number' => 'CKPN/MANUAL/001',
        'branch_id' => $this->branch->getKey(),
        'transaction_date' => '2026-05-31',
        'reference_type' => 'MANUAL',
        'reference_id' => 1,
        'description' => 'Manual provision',
        'total_debit' => '50000.00',
        'total_credit' => '50000.00',
        'created_by' => $this->supervisor->getKey(),
    ]);

    DB::table('journal_details')->insert([
        [
            'journal_header_id' => $headerId,
            'transaction_date' => '2026-05-31',
            'coa_id' => $this->expenseCoa->getKey(),
            'debit' => '50000.00',
            'credit' => '0.00',
        ],
        [
            'journal_header_id' => $headerId,
            'transaction_date' => '2026-05-31',
            'coa_id' => $this->provisionCoa->getKey(),
            'debit' => '0.00',
            'credit' => '50000.00',
        ],
    ]);

    $service = app(CkpnProvisionService::class);
    $result = $service->calculateAndPostCkpn(2026, 6, $this->branch->getKey(), $this->supervisor->getKey());

    // Required: 10M * 1% = 100,000
    // Existing: 50,000
    // Incremental: 50,000
    expect($result->totalProvisionRequired)->toBe('100000.00')
        ->and($result->totalProvisionExisting)->toBe('50000.00')
        ->and($result->totalProvisionIncremental)->toBe('50000.00');

    // Verify incremental journal amount
    $journal = DB::table('journal_headers')->where('id', $result->journalId)->first();
    expect((string) $journal->total_debit)->toBe('50000.00');
});
