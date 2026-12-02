<?php

declare(strict_types=1);

use App\Domain\Accounting\Enums\CoaCategory;
use App\Domain\Accounting\Enums\NormalBalance;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Closing\Enums\AccountingPeriodStatus;
use App\Domain\Closing\Models\AccountingPeriod;
use App\Domain\Closing\ShuDistributionService;
use App\Domain\Parameter\Enums\ParameterDataType;
use App\Domain\Parameter\Models\SystemParameter;
use App\Domain\Security\Models\Branch;
use App\Models\User;
use Illuminate\Support\Facades\DB;

it('distributes SHU after closed period and rejects when not closed', function (): void {
    $branch = Branch::factory()->create();
    $maker = User::factory()->create();
    $approver = User::factory()->create();
    foreach (['4-30-01-00', '4-30-02-00', '4-10-01-00', '2-20-01-00', '9-20-01-00', '2-40-01-00'] as $i => $code) {
        CoaAccount::factory()->create(['code' => $code, 'category' => $i === 4 ? CoaCategory::BENEVOLENT_FUND : CoaCategory::EQUITY, 'normal_balance' => $code === '4-30-01-00' ? NormalBalance::DEBIT : NormalBalance::CREDIT]);
    }
    foreach ([['shu.pct_reserve_fund', '25.00'], ['shu.pct_member_capital', '40.00'], ['shu.pct_member_business', '32.50'], ['shu.pct_entity_zakat', '2.50'], ['shu.pct_board_bonus', '0.00']] as [$k, $v]) {
        SystemParameter::factory()->create(['param_key' => $k, 'data_type' => ParameterDataType::DECIMAL, 'default_value' => $v, 'current_value' => $v]);
    }

    $period = AccountingPeriod::factory()->create(['branch_id' => $branch->id, 'business_date' => '2026-12-31', 'status' => AccountingPeriodStatus::OPEN]);
    $svc = app(ShuDistributionService::class);

    expect(fn () => $svc->distribute($branch->id, '2026-12-31', '1000000.00', $maker->id, $approver->id))->toThrow(RuntimeException::class);

    $period->update(['status' => AccountingPeriodStatus::CLOSED]);
    AccountingPeriod::factory()->create(['branch_id' => $branch->id, 'business_date' => '2027-01-02', 'status' => AccountingPeriodStatus::OPEN]);
    $svc->distribute($branch->id, '2026-12-31', '1000000.00', $maker->id, $approver->id, '2027-01-02');

    $distributed = (string) DB::table('journal_details')->join('journal_headers', function ($j) {
        $j->on('journal_headers.id', '=', 'journal_details.journal_header_id')->on('journal_headers.transaction_date', '=', 'journal_details.transaction_date');
    })->where('journal_headers.reference_type', 'SHU_DISTRIBUTION')->sum('journal_details.credit');
    expect($distributed)->toBe('1000000.00');
});
