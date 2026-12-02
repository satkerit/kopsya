<?php

declare(strict_types=1);

use App\Domain\Accounting\Enums\CoaCategory;
use App\Domain\Accounting\Enums\NormalBalance;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Closing\Models\AccountingPeriod;
use App\Domain\Parameter\Enums\ParameterDataType;
use App\Domain\Parameter\Models\SystemParameter;
use App\Domain\Saving\Enums\SavingAkadType;
use App\Domain\Saving\Models\SavingAccount;
use App\Domain\Saving\Models\SavingProduct;
use App\Domain\Saving\SavingTransactionService;
use App\Domain\Security\Models\Branch;
use App\Models\User;
use Illuminate\Database\QueryException;

function setupSaving(Branch $branch): array
{
    $user = User::factory()->create();
    AccountingPeriod::factory()->create(['branch_id' => $branch->id, 'business_date' => '2026-06-15']);
    $cash = CoaAccount::factory()->create(['code' => '1-10-01-01', 'name' => 'Kas Teller', 'category' => CoaCategory::ASSET, 'normal_balance' => NormalBalance::DEBIT]);
    $liab = CoaAccount::factory()->create(['code' => '2-10-01-01', 'name' => 'Tabungan Wadiah', 'category' => CoaCategory::LIABILITY, 'normal_balance' => NormalBalance::CREDIT]);
    SystemParameter::factory()->create(['param_key' => 'saving.min_balance_wadiah', 'data_type' => ParameterDataType::DECIMAL, 'default_value' => '10000.00', 'current_value' => '10000.00']);

    $product = SavingProduct::factory()->create(['akad_type' => SavingAkadType::WADIAH, 'nisbah_member' => null, 'nisbah_coop' => null, 'deposit_coa_id' => $cash->id, 'liability_coa_id' => $liab->id]);
    $account = SavingAccount::factory()->create(['branch_id' => $branch->id, 'saving_product_id' => $product->id, 'balance' => '0.00']);

    return [$user, $product, $account];
}

it('enforces minimum balance, idempotency, and wadiah nisbah rules', function (): void {
    $branch = Branch::factory()->create();
    [$user, $product, $account] = setupSaving($branch);
    $svc = app(SavingTransactionService::class);

    $id1 = $svc->deposit($account, '50000.00', '2026-06-15', 'dep-1', 'TELLER', 1, 'Setoran', $user->id);
    $id2 = $svc->deposit($account, '50000.00', '2026-06-15', 'dep-1', 'TELLER', 1, 'Setoran', $user->id);

    expect($id1)->toBe($id2)
        ->and($account->fresh()->balance)->toBe('50000.00');

    expect(fn () => $svc->withdraw($account->fresh(), '45000.00', '2026-06-15', 'wd-1', 'TELLER', 2, 'Tarik', $user->id))
        ->toThrow(RuntimeException::class, 'Saldo tidak mencukupi batas minimum.');

    expect(fn () => SavingProduct::factory()->create([
        'akad_type' => SavingAkadType::WADIAH,
        'nisbah_member' => '60.00',
        'nisbah_coop' => '40.00',
    ]))->toThrow(QueryException::class);
});
