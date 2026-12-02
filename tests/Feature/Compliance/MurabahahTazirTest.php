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
use App\Domain\Security\Models\Branch;
use App\Models\User;
use Illuminate\Support\Facades\DB;

it('posts tazir to benevolent fund and never to revenue head 5', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    AccountingPeriod::factory()->create(['branch_id' => $branch->id, 'business_date' => '2026-06-15']);
    CoaAccount::factory()->create(['code' => '1-10-01-00', 'category' => CoaCategory::ASSET, 'normal_balance' => NormalBalance::DEBIT]);
    $tazir = CoaAccount::factory()->create(['code' => '9-10-01-00', 'category' => CoaCategory::BENEVOLENT_FUND, 'normal_balance' => NormalBalance::CREDIT]);
    $rev = CoaAccount::factory()->create(['code' => '5-99-99-99', 'category' => CoaCategory::REVENUE, 'normal_balance' => NormalBalance::CREDIT]);
    $acc = FinancingAccount::factory()->create(['branch_id' => $branch->id, 'akad_type' => FinancingAkadType::MURABAHAH, 'status' => FinancingStatus::ACTIVE, 'created_by' => $user->id]);

    app(FinancingInstallmentService::class)->postTazir($acc, '25000.00', '2026-06-15', 'tz-1', $user->id);

    expect(bccomp((string) DB::table('journal_details')->where('coa_id', $tazir->id)->sum('credit'), '25000.00', 2))->toBe(0)
        ->and(bccomp((string) DB::table('journal_details')->where('coa_id', $rev->id)->sum('credit'), '0.00', 2))->toBe(0);
});
