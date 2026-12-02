<?php

declare(strict_types=1);

use App\Domain\Accounting\Enums\CoaCategory;
use App\Domain\Accounting\Enums\NormalBalance;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Closing\Models\AccountingPeriod;
use App\Domain\Closing\ProfitDistributionService;
use App\Domain\Parameter\Enums\ParameterDataType;
use App\Domain\Parameter\Models\SystemParameter;
use App\Domain\Security\Models\Branch;
use App\Models\User;
use Illuminate\Support\Facades\DB;

it('calculates tax and is idempotent', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    AccountingPeriod::factory()->create(['branch_id' => $branch->id, 'business_date' => '2026-06-30']);
    SystemParameter::factory()->create(['param_key' => 'sharia.pph_saving_threshold', 'data_type' => ParameterDataType::DECIMAL, 'default_value' => '240000.00', 'current_value' => '240000.00']);
    CoaAccount::factory()->create(['code' => '5-20-01-00', 'category' => CoaCategory::REVENUE, 'normal_balance' => NormalBalance::DEBIT]);
    CoaAccount::factory()->create(['code' => '2-10-01-00', 'category' => CoaCategory::LIABILITY, 'normal_balance' => NormalBalance::CREDIT]);
    CoaAccount::factory()->create(['code' => '2-30-02-00', 'category' => CoaCategory::LIABILITY, 'normal_balance' => NormalBalance::CREDIT]);

    $svc = app(ProfitDistributionService::class);

    $r1 = $svc->distribute($branch->id, '202606', '200000.00', '2026-06-30', $user->id);
    expect($r1->taxAmount)->toBe('0.00');

    // different period for 300000 case
    $r2 = $svc->distribute($branch->id, '202607', '300000.00', '2026-06-30', $user->id);
    expect($r2->taxAmount)->toBe('30000.00');

    $count = DB::table('journal_headers')->where('reference_type', 'PROFIT_DIST')->count();
    $svc->distribute($branch->id, '202606', '200000.00', '2026-06-30', $user->id);
    expect(DB::table('journal_headers')->where('reference_type', 'PROFIT_DIST')->count())->toBe($count);
});
