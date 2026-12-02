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

it('applies PPh threshold correctly', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    AccountingPeriod::factory()->create(['branch_id' => $branch->id, 'business_date' => '2026-06-30']);
    SystemParameter::factory()->create(['param_key' => 'sharia.pph_saving_threshold', 'data_type' => ParameterDataType::DECIMAL, 'default_value' => '240000.00', 'current_value' => '240000.00']);
    CoaAccount::factory()->create(['code' => '5-20-01-00', 'category' => CoaCategory::REVENUE, 'normal_balance' => NormalBalance::DEBIT]);
    CoaAccount::factory()->create(['code' => '2-10-01-00', 'category' => CoaCategory::LIABILITY, 'normal_balance' => NormalBalance::CREDIT]);
    CoaAccount::factory()->create(['code' => '2-30-02-00', 'category' => CoaCategory::LIABILITY, 'normal_balance' => NormalBalance::CREDIT]);

    $svc = app(ProfitDistributionService::class);
    expect($svc->distribute($branch->id, '202601', '200000.00', '2026-06-30', $user->id)->taxAmount)->toBe('0.00');
    expect($svc->distribute($branch->id, '202602', '300000.00', '2026-06-30', $user->id)->taxAmount)->toBe('30000.00');
});
