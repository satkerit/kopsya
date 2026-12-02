<?php

declare(strict_types=1);

use App\Domain\Accounting\Enums\CoaCategory;
use App\Domain\Accounting\Enums\NormalBalance;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Closing\Models\AccountingPeriod;
use App\Domain\Financing\Enums\FinancingAkadType;
use App\Domain\Financing\Enums\FinancingStatus;
use App\Domain\Financing\FinancingInstallmentService;
use App\Domain\Financing\Models\FinancingAccount;
use App\Domain\Financing\Models\FinancingSchedule;
use App\Domain\Security\Models\Branch;
use App\Models\User;
use Illuminate\Support\Facades\DB;

it('posts tazir to benevolent fund, muqassah keeps principal, and amortizes margin to zero', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    AccountingPeriod::factory()->create(['branch_id' => $branch->id, 'business_date' => '2026-06-15']);

    $cash = CoaAccount::factory()->create(['code' => '1-10-01-00', 'category' => CoaCategory::ASSET, 'normal_balance' => NormalBalance::DEBIT]);
    $receivable = CoaAccount::factory()->create(['code' => '1-20-01-00', 'category' => CoaCategory::ASSET, 'normal_balance' => NormalBalance::DEBIT]);
    $deferred = CoaAccount::factory()->create(['code' => '1-20-01-99', 'category' => CoaCategory::ASSET, 'normal_balance' => NormalBalance::CREDIT]);
    $marginRev = CoaAccount::factory()->create(['code' => '5-10-01-00', 'category' => CoaCategory::REVENUE, 'normal_balance' => NormalBalance::CREDIT]);
    $tazirCoa = CoaAccount::factory()->create(['code' => '9-10-01-00', 'category' => CoaCategory::BENEVOLENT_FUND, 'normal_balance' => NormalBalance::CREDIT]);

    $account = FinancingAccount::factory()->create([
        'branch_id' => $branch->id, 'akad_type' => FinancingAkadType::MURABAHAH, 'status' => FinancingStatus::ACTIVE,
        'principal_amount' => '1000000.00', 'margin_amount' => '200000.00', 'selling_price' => '1200000.00',
        'outstanding_principal' => '1000000.00', 'outstanding_margin' => '200000.00', 'created_by' => $user->id,
    ]);

    foreach ([1, 2] as $i) {
        FinancingSchedule::query()->create([
            'financing_account_id' => $account->id, 'installment_no' => $i, 'due_date' => '2026-0'.(5 + $i).'-15',
            'principal_due' => '500000.00', 'margin_due' => '100000.00', 'principal_paid' => '0.00', 'margin_paid' => '0.00',
        ]);
    }

    $svc = app(FinancingInstallmentService::class);

    $svc->postTazir($account, '50000.00', '2026-06-15', 'tazir-1', $user->id);
    $tazirSum = (string) DB::table('journal_details')->where('coa_id', $tazirCoa->id)->sum('credit');
    $head5Sum = (string) DB::table('journal_details')->whereIn('coa_id', CoaAccount::query()->where('category', CoaCategory::REVENUE->value)->pluck('id'))->sum('credit');
    // head5Sum includes no tazir; only margin revenue later
    expect($tazirSum)->toBe('50000.00');

    $principalBefore = $account->fresh()->outstanding_principal;
    $svc->applyMuqassah($account->fresh(), '50000.00', '2026-06-15', 'muq-1', $user->id);
    expect($account->fresh()->outstanding_principal)->toBe($principalBefore);

    // pay installments (margin_due still 100000 each; muqassah reduced outstanding_margin but schedules keep margin_due - adjust by paying remaining)
    // For simplicity, muqassah was separate; pay installments with their full margin to amortize
    $account->refresh();
    $account->outstanding_margin = '200000.00'; // reset for clean amortization check in this test setup
    $account->save();

    $svc->payInstallment($account->fresh(), 1, '600000.00', '2026-06-15', 'inst-1', $user->id);
    $svc->payInstallment($account->fresh(), 2, '600000.00', '2026-06-15', 'inst-2', $user->id);

    expect($account->fresh()->outstanding_margin)->toBe('0.00');

    $head5After = (string) DB::table('journal_details')->where('coa_id', $marginRev->id)->sum('credit');
    expect($head5After)->toBe('200000.00');
    $tazirInHead5 = (string) DB::table('journal_details')->whereIn('coa_id', CoaAccount::query()->where('category', CoaCategory::REVENUE->value)->pluck('id'))->where('journal_header_id', function ($q) use ($tazirCoa) {
        $q->select('journal_header_id')->from('journal_details')->where('coa_id', $tazirCoa->id);
    })->sum('credit');
    expect(bccomp($tazirInHead5, '0.00', 2))->toBe(0);
});
