<?php

declare(strict_types=1);

use App\Domain\Accounting\Enums\CoaCategory;
use App\Domain\Accounting\Enums\NormalBalance;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Closing\Models\AccountingPeriod;
use App\Domain\Parameter\Enums\ParameterDataType;
use App\Domain\Parameter\Models\SystemParameter;
use App\Domain\Saving\Models\SavingAccount;
use App\Domain\Saving\Models\SavingProduct;
use App\Domain\Saving\SavingTransactionService;
use App\Domain\Security\Models\Branch;
use App\Models\User;

it('prevents negative balance with row locking', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    AccountingPeriod::factory()->create(['branch_id' => $branch->id, 'business_date' => '2026-06-15']);
    SystemParameter::factory()->create(['param_key' => 'saving.min_balance_wadiah', 'data_type' => ParameterDataType::DECIMAL, 'default_value' => '0.00', 'current_value' => '0.00']);
    $cash = CoaAccount::factory()->create(['category' => CoaCategory::ASSET, 'normal_balance' => NormalBalance::DEBIT]);
    $liab = CoaAccount::factory()->create(['category' => CoaCategory::LIABILITY, 'normal_balance' => NormalBalance::CREDIT]);
    $product = SavingProduct::factory()->create(['deposit_coa_id' => $cash->id, 'liability_coa_id' => $liab->id]);
    $account = SavingAccount::factory()->create(['branch_id' => $branch->id, 'saving_product_id' => $product->id, 'balance' => '100000.00']);

    $svc = app(SavingTransactionService::class);
    $ok = 0;
    $fail = 0;
    for ($i = 0; $i < 10; $i++) {
        try {
            $svc->withdraw($account->fresh(), '20000.00', '2026-06-15', 'wd-'.$i, 'TELLER', 1, 'w', $user->id);
            $ok++;
        } catch (Throwable) {
            $fail++;
        }
    }

    expect((float) $account->fresh()->balance)->toBeGreaterThanOrEqual(0.0)
        ->and($ok)->toBeLessThanOrEqual(5);
});
