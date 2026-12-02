<?php

declare(strict_types=1);

use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Closing\ClosingPipelineService;
use App\Domain\Closing\Enums\AccountingPeriodStatus;
use App\Domain\Closing\Models\AccountingPeriod;
use App\Domain\Financing\Models\FinancingAccount;
use App\Domain\Parameter\Models\SystemParameter;
use App\Domain\Saving\Models\SavingAccount;
use App\Domain\Security\Models\Branch;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    // Create COA accounts needed for closing
    CoaAccount::factory()->create(['code' => '1-10-01-00', 'name' => 'Kas', 'category' => 'ASSET', 'normal_balance' => 'DEBIT']);
    CoaAccount::factory()->create(['code' => '1-20-01-00', 'name' => 'Piutang Bruto', 'category' => 'ASSET', 'normal_balance' => 'DEBIT']);
    CoaAccount::factory()->create(['code' => '1-39-01-00', 'name' => 'Cadangan CKPN', 'category' => 'ASSET', 'normal_balance' => 'CREDIT']);
    CoaAccount::factory()->create(['code' => '1-80-01-00', 'name' => 'RAK Aktiva', 'category' => 'ASSET', 'normal_balance' => 'DEBIT', 'is_rak' => true]);
    CoaAccount::factory()->create(['code' => '2-10-01-00', 'name' => 'Simpanan Wadiah', 'category' => 'LIABILITY', 'normal_balance' => 'CREDIT']);
    CoaAccount::factory()->create(['code' => '2-30-01-00', 'name' => 'Utang Pajak', 'category' => 'LIABILITY', 'normal_balance' => 'CREDIT']);
    CoaAccount::factory()->create(['code' => '2-80-01-00', 'name' => 'RAK Pasiva', 'category' => 'LIABILITY', 'normal_balance' => 'CREDIT', 'is_rak' => true]);
    CoaAccount::factory()->create(['code' => '4-30-01-00', 'name' => 'SHU Tahun Berjalan', 'category' => 'EQUITY', 'normal_balance' => 'CREDIT']);
    CoaAccount::factory()->create(['code' => '5-10-01-00', 'name' => 'Pendapatan Margin Murabahah', 'category' => 'REVENUE', 'normal_balance' => 'CREDIT']);
    CoaAccount::factory()->create(['code' => '5-20-01-00', 'name' => 'Beban Bagi Hasil', 'category' => 'REVENUE', 'normal_balance' => 'DEBIT']); // Contra revenue
    CoaAccount::factory()->create(['code' => '6-10-01-00', 'name' => 'Beban Gaji', 'category' => 'EXPENSE', 'normal_balance' => 'DEBIT']);
    CoaAccount::factory()->create(['code' => '6-30-01-00', 'name' => 'Beban CKPN', 'category' => 'EXPENSE', 'normal_balance' => 'DEBIT']);

    // Create system parameters
    SystemParameter::factory()->create([
        'param_key' => 'general.head_office_branch_id',
        'default_value' => '1',
        'current_value' => '1',
        'data_type' => 'INTEGER',
    ]);
    SystemParameter::factory()->create([
        'param_key' => 'accounting.rak_asset_coa_id',
        'default_value' => (string) CoaAccount::where('code', '1-80-01-00')->value('id'),
        'current_value' => (string) CoaAccount::where('code', '1-80-01-00')->value('id'),
        'data_type' => 'COA_ID',
    ]);
    SystemParameter::factory()->create([
        'param_key' => 'accounting.rak_liability_coa_id',
        'default_value' => (string) CoaAccount::where('code', '2-80-01-00')->value('id'),
        'current_value' => (string) CoaAccount::where('code', '2-80-01-00')->value('id'),
        'data_type' => 'COA_ID',
    ]);
    SystemParameter::factory()->create([
        'param_key' => 'financing.dpd_kol_2_max',
        'default_value' => '90',
        'current_value' => '90',
        'data_type' => 'INTEGER',
    ]);
    SystemParameter::factory()->create([
        'param_key' => 'financing.dpd_kol_3_max',
        'default_value' => '180',
        'current_value' => '180',
        'data_type' => 'INTEGER',
    ]);
    SystemParameter::factory()->create([
        'param_key' => 'financing.ckpn_rate_kol_1',
        'default_value' => '1.00',
        'current_value' => '1.00',
        'data_type' => 'DECIMAL',
    ]);
    SystemParameter::factory()->create([
        'param_key' => 'financing.ckpn_rate_kol_2',
        'default_value' => '5.00',
        'current_value' => '5.00',
        'data_type' => 'DECIMAL',
    ]);
    SystemParameter::factory()->create([
        'param_key' => 'financing.ckpn_rate_kol_3',
        'default_value' => '15.00',
        'current_value' => '15.00',
        'data_type' => 'DECIMAL',
    ]);
    SystemParameter::factory()->create([
        'param_key' => 'financing.ckpn_rate_kol_4',
        'default_value' => '50.00',
        'current_value' => '50.00',
        'data_type' => 'DECIMAL',
    ]);
});

it('runs EOD closing successfully on regular day', function (): void {
    // Don't force ID 1, let factory assign it
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    
    // Update parameter to match the created branch as head office
    SystemParameter::where('param_key', 'general.head_office_branch_id')
        ->update(['current_value' => (string) $branch->id]);
    
    $period = AccountingPeriod::factory()->create([
        'branch_id' => $branch->id,
        'business_date' => '2026-06-15',
        'status' => AccountingPeriodStatus::OPEN,
    ]);

    // Create active saving account for snapshot
    SavingAccount::factory()->create([
        'branch_id' => $branch->id,
        'status' => 'ACTIVE',
        'balance' => '1000000.00',
    ]);

    $service = app(ClosingPipelineService::class);
    $result = $service->runClosingPipeline('2026-06-15', $branch->id, $user->id);

    expect($result)->toBeArray()
        ->and($result['status'])->toBe('CLOSED_SUCCESS')
        ->and($result['branch_id'])->toBe($branch->id)
        ->and($result['closed_date'])->toBe('2026-06-15')
        ->and($result['eom_executed'])->toBeFalse()
        ->and($result['eoy_executed'])->toBeFalse();

    $period->refresh();
    expect($period->status)->toBe(AccountingPeriodStatus::CLOSED)
        ->and($period->eod_completed_at)->not->toBeNull()
        ->and($period->eom_completed_at)->toBeNull()
        ->and($period->eoy_completed_at)->toBeNull();

    // Verify saving_daily_balances snapshot was created
    expect(DB::table('saving_daily_balances')
        ->where('branch_id', $branch->id)
        ->whereDate('balance_date', '2026-06-15')
        ->exists())->toBeTrue();
});

it('runs EOM closing with profit distribution and CKPN', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    
    // Update parameter to match the created branch as head office
    SystemParameter::where('param_key', 'general.head_office_branch_id')
        ->update(['current_value' => (string) $branch->id]);
    
    $period = AccountingPeriod::factory()->create([
        'branch_id' => $branch->id,
        'business_date' => '2026-06-30', // Last day of month
        'status' => AccountingPeriodStatus::OPEN,
    ]);

    // Create active saving account
    SavingAccount::factory()->create([
        'branch_id' => $branch->id,
        'status' => 'ACTIVE',
        'balance' => '5000000.00',
    ]);

    // Create active financing account for CKPN
    FinancingAccount::factory()->create([
        'branch_id' => $branch->id,
        'status' => 'ACTIVE',
        'outstanding_principal' => '10000000.00',
    ]);

    $service = app(ClosingPipelineService::class);
    $result = $service->runClosingPipeline('2026-06-30', $branch->id, $user->id);

    expect($result)->toBeArray()
        ->and($result['status'])->toBe('CLOSED_SUCCESS')
        ->and($result['eom_executed'])->toBeTrue()
        ->and($result['eoy_executed'])->toBeFalse();

    $period->refresh();
    expect($period->status)->toBe(AccountingPeriodStatus::CLOSED)
        ->and($period->eod_completed_at)->not->toBeNull()
        ->and($period->eom_completed_at)->not->toBeNull()
        ->and($period->eoy_completed_at)->toBeNull();
});

it('runs EOY closing with nominal account closure', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    
    // Update parameter to match the created branch as head office
    SystemParameter::where('param_key', 'general.head_office_branch_id')
        ->update(['current_value' => (string) $branch->id]);
    
    $period = AccountingPeriod::factory()->create([
        'branch_id' => $branch->id,
        'business_date' => '2026-12-31', // Last day of year
        'status' => AccountingPeriodStatus::OPEN,
    ]);

    // Create some revenue and expense journal entries via raw DB
    // (Normally created by JournalEngineService but we insert directly for test)
    $revenueCoaId = CoaAccount::where('code', '5-10-01-00')->value('id');
    $expenseCoaId = CoaAccount::where('code', '6-10-01-00')->value('id');
    $cashCoaId = CoaAccount::where('code', '1-10-01-00')->value('id');

    // Insert journal header for revenue
    $headerRevenueId = DB::table('journal_headers')->insertGetId([
        'journal_number' => 'JV/TEST/REV/001',
        'branch_id' => $branch->id,
        'transaction_date' => '2026-12-15',
        'posting_timestamp' => now(),
        'reference_type' => 'TEST',
        'reference_id' => 1,
        'description' => 'Test Revenue',
        'total_debit' => '1000000.00',
        'total_credit' => '1000000.00',
        'created_by' => $user->id,
        'approved_by' => null,
    ]);

    DB::table('journal_details')->insert([
        ['journal_header_id' => $headerRevenueId, 'transaction_date' => '2026-12-15', 'coa_id' => $cashCoaId, 'debit' => '1000000.00', 'credit' => '0.00'],
        ['journal_header_id' => $headerRevenueId, 'transaction_date' => '2026-12-15', 'coa_id' => $revenueCoaId, 'debit' => '0.00', 'credit' => '1000000.00'],
    ]);

    // Insert journal header for expense
    $headerExpenseId = DB::table('journal_headers')->insertGetId([
        'journal_number' => 'JV/TEST/EXP/001',
        'branch_id' => $branch->id,
        'transaction_date' => '2026-12-20',
        'posting_timestamp' => now(),
        'reference_type' => 'TEST',
        'reference_id' => 2,
        'description' => 'Test Expense',
        'total_debit' => '500000.00',
        'total_credit' => '500000.00',
        'created_by' => $user->id,
        'approved_by' => null,
    ]);

    DB::table('journal_details')->insert([
        ['journal_header_id' => $headerExpenseId, 'transaction_date' => '2026-12-20', 'coa_id' => $expenseCoaId, 'debit' => '500000.00', 'credit' => '0.00'],
        ['journal_header_id' => $headerExpenseId, 'transaction_date' => '2026-12-20', 'coa_id' => $cashCoaId, 'debit' => '0.00', 'credit' => '500000.00'],
    ]);

    $service = app(ClosingPipelineService::class);
    $result = $service->runClosingPipeline('2026-12-31', $branch->id, $user->id);

    expect($result)->toBeArray()
        ->and($result['status'])->toBe('CLOSED_SUCCESS')
        ->and($result['eom_executed'])->toBeTrue()
        ->and($result['eoy_executed'])->toBeTrue();

    $period->refresh();
    expect($period->status)->toBe(AccountingPeriodStatus::CLOSED)
        ->and($period->eod_completed_at)->not->toBeNull()
        ->and($period->eom_completed_at)->not->toBeNull()
        ->and($period->eoy_completed_at)->not->toBeNull();

    // Verify nominal accounts were closed to SHU (check for EOY closing journal)
    expect(DB::table('journal_headers')
        ->where('branch_id', $branch->id)
        ->where('reference_type', 'EOY_CLOSING')
        ->exists())->toBeTrue();
});

it('validates RAK zero-sum at HEAD_OFFICE only', function (): void {
    $headOffice = Branch::factory()->create();
    $otherBranch = Branch::factory()->create();
    $user = User::factory()->create();
    
    // Set as head office
    SystemParameter::where('param_key', 'general.head_office_branch_id')
        ->update(['current_value' => (string) $headOffice->id]);

    AccountingPeriod::factory()->create([
        'branch_id' => $headOffice->id,
        'business_date' => '2026-06-15',
        'status' => AccountingPeriodStatus::OPEN,
    ]);

    // Insert unbalanced RAK entries (will cause validation failure)
    $rakAssetId = CoaAccount::where('code', '1-80-01-00')->value('id');
    $headerId = DB::table('journal_headers')->insertGetId([
        'journal_number' => 'JV/RAK/UNBALANCED',
        'branch_id' => $headOffice->id,
        'transaction_date' => '2026-06-15',
        'posting_timestamp' => now(),
        'reference_type' => 'TEST',
        'reference_id' => 999,
        'description' => 'Unbalanced RAK',
        'total_debit' => '1000000.00',
        'total_credit' => '1000000.00',
        'created_by' => $user->id,
    ]);

    $cashCoaId = CoaAccount::where('code', '1-10-01-00')->value('id');
    DB::table('journal_details')->insert([
        ['journal_header_id' => $headerId, 'transaction_date' => '2026-06-15', 'coa_id' => $rakAssetId, 'debit' => '1000000.00', 'credit' => '0.00'],
        ['journal_header_id' => $headerId, 'transaction_date' => '2026-06-15', 'coa_id' => $cashCoaId, 'debit' => '0.00', 'credit' => '1000000.00'],
    ]);

    $service = app(ClosingPipelineService::class);

    // Should fail RAK validation for HEAD_OFFICE
    expect(fn () => $service->runClosingPipeline('2026-06-15', $headOffice->id, $user->id))
        ->toThrow(RuntimeException::class, 'RAK tidak seimbang');
});

it('rejects closing when period is not OPEN', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    $period = AccountingPeriod::factory()->create([
        'branch_id' => $branch->id,
        'business_date' => '2026-06-15',
        'status' => AccountingPeriodStatus::CLOSED,
    ]);

    $service = app(ClosingPipelineService::class);

    expect(fn () => $service->runClosingPipeline('2026-06-15', $branch->id, $user->id))
        ->toThrow(RuntimeException::class, 'sudah ditutup');
});

it('prevents concurrent closing with advisory lock', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    AccountingPeriod::factory()->create([
        'branch_id' => $branch->id,
        'business_date' => '2026-06-15',
        'status' => AccountingPeriodStatus::OPEN,
    ]);

    // PostgreSQL advisory locks are re-entrant per session, so the lock must be
    // held by a *different* session to simulate concurrent closing.
    $config = config('database.connections.pgsql');
    $other = new PDO(
        sprintf('pgsql:host=%s;port=%s;dbname=%s', $config['host'], $config['port'], $config['database']),
        $config['username'],
        $config['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
    );
    $other->exec(sprintf('SELECT pg_advisory_lock(990011, %d)', $branch->id));

    $service = app(ClosingPipelineService::class);

    try {
        // Should fail because the lock is held by another session
        expect(fn () => $service->runClosingPipeline('2026-06-15', $branch->id, $user->id))
            ->toThrow(RuntimeException::class, 'sedang berjalan');
    } finally {
        $other->exec(sprintf('SELECT pg_advisory_unlock(990011, %d)', $branch->id));
        $other = null;
    }
});

it('is idempotent when re-run on same period', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    $date = '2026-06-15';
    
    // Update parameter to match the created branch as head office
    SystemParameter::where('param_key', 'general.head_office_branch_id')
        ->update(['current_value' => (string) $branch->id]);

    // First run - should create period and close
    AccountingPeriod::factory()->create([
        'branch_id' => $branch->id,
        'business_date' => $date,
        'status' => AccountingPeriodStatus::OPEN,
    ]);

    $service = app(ClosingPipelineService::class);
    $result1 = $service->runClosingPipeline($date, $branch->id, $user->id);

    expect($result1['status'])->toBe('CLOSED_SUCCESS');

    // Second run - should reject because period is already CLOSED
    expect(fn () => $service->runClosingPipeline($date, $branch->id, $user->id))
        ->toThrow(RuntimeException::class, 'sudah ditutup');
});

it('rolls up daily COA balances correctly', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    $period = AccountingPeriod::factory()->create([
        'branch_id' => $branch->id,
        'business_date' => '2026-06-15',
        'status' => AccountingPeriodStatus::OPEN,
    ]);

    $cashCoaId = CoaAccount::where('code', '1-10-01-00')->value('id');
    $liabilityCoaId = CoaAccount::where('code', '2-10-01-00')->value('id');

    // Insert a balanced journal
    $headerId = DB::table('journal_headers')->insertGetId([
        'journal_number' => 'JV/ROLLUP/001',
        'branch_id' => $branch->id,
        'transaction_date' => '2026-06-15',
        'posting_timestamp' => now(),
        'reference_type' => 'TEST',
        'reference_id' => 1,
        'description' => 'Test Rollup',
        'total_debit' => '500000.00',
        'total_credit' => '500000.00',
        'created_by' => $user->id,
    ]);

    DB::table('journal_details')->insert([
        ['journal_header_id' => $headerId, 'transaction_date' => '2026-06-15', 'coa_id' => $cashCoaId, 'debit' => '500000.00', 'credit' => '0.00'],
        ['journal_header_id' => $headerId, 'transaction_date' => '2026-06-15', 'coa_id' => $liabilityCoaId, 'debit' => '0.00', 'credit' => '500000.00'],
    ]);

    $service = app(ClosingPipelineService::class);
    $service->runClosingPipeline('2026-06-15', $branch->id, $user->id);

    // Verify branch_coa_balances was created with correct mutations
    $cashBalance = DB::table('branch_coa_balances')
        ->where('branch_id', $branch->id)
        ->where('coa_id', $cashCoaId)
        ->whereDate('period_date', '2026-06-15')
        ->first();

    expect($cashBalance)->not->toBeNull()
        ->and($cashBalance->debit_mutation)->toBe('500000.00')
        ->and($cashBalance->credit_mutation)->toBe('0.00')
        ->and($cashBalance->closing_balance)->toBe('500000.00'); // Debit normal balance

    $liabilityBalance = DB::table('branch_coa_balances')
        ->where('branch_id', $branch->id)
        ->where('coa_id', $liabilityCoaId)
        ->whereDate('period_date', '2026-06-15')
        ->first();

    expect($liabilityBalance)->not->toBeNull()
        ->and($liabilityBalance->debit_mutation)->toBe('0.00')
        ->and($liabilityBalance->credit_mutation)->toBe('500000.00')
        ->and($liabilityBalance->closing_balance)->toBe('500000.00'); // Credit normal balance
});
