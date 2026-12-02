<?php

declare(strict_types=1);

use App\Domain\Accounting\Enums\CoaCategory;
use App\Domain\Accounting\Enums\NormalBalance;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Closing\Models\AccountingPeriod;
use App\Domain\Parameter\Enums\ParameterDataType;
use App\Domain\Parameter\Models\SystemParameter;
use App\Domain\Saving\InterBranchSavingService;
use App\Domain\Security\Models\Branch;
use App\Models\User;
use Illuminate\Support\Facades\DB;

it('produces balanced RAK legs across branches', function (): void {
    $a = Branch::factory()->create();
    $b = Branch::factory()->create();
    $u = User::factory()->create();
    AccountingPeriod::factory()->create(['branch_id' => $a->id, 'business_date' => '2026-06-15']);
    AccountingPeriod::factory()->create(['branch_id' => $b->id, 'business_date' => '2026-06-15']);
    $rakA = CoaAccount::factory()->create(['code' => '1-80-01-00', 'is_rak' => true]);
    $rakP = CoaAccount::factory()->create(['code' => '2-80-01-00', 'category' => CoaCategory::LIABILITY, 'normal_balance' => NormalBalance::CREDIT, 'is_rak' => true]);
    $cash = CoaAccount::factory()->create();
    $sav = CoaAccount::factory()->create(['category' => CoaCategory::LIABILITY, 'normal_balance' => NormalBalance::CREDIT]);
    SystemParameter::factory()->create(['param_key' => 'accounting.rak_asset_coa_id', 'data_type' => ParameterDataType::COA_ID, 'default_value' => '1-80-01-00', 'current_value' => '1-80-01-00']);
    SystemParameter::factory()->create(['param_key' => 'accounting.rak_liability_coa_id', 'data_type' => ParameterDataType::COA_ID, 'default_value' => '2-80-01-00', 'current_value' => '2-80-01-00']);

    app(InterBranchSavingService::class)->post($a->id, $b->id, '1000.00', '2026-06-15', 'JV/RAK/1/A', 'JV/RAK/1/B', 'TELLER', 1, 'tes', $u->id, $cash->id, $sav->id);

    expect((string) DB::table('journal_details')->where('coa_id', $rakA->id)->sum('debit'))
        ->toBe((string) DB::table('journal_details')->where('coa_id', $rakP->id)->sum('credit'));
});
