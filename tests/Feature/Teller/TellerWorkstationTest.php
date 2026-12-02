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
use App\Domain\Security\Models\Branch;
use App\Domain\Security\Models\Permission;
use App\Domain\Security\Models\Role;
use App\Domain\Security\Models\UserBranchRole;
use App\Livewire\Teller\TellerWorkstation;
use App\Models\User;
use Livewire\Livewire;

function grantTellerPermissions(User $user, Branch $branch, array $codes): void
{
    $role = Role::factory()->create();
    $permissions = collect($codes)->map(fn (string $code) => Permission::factory()->create([
        'module' => 'TELLER',
        'code' => $code,
    ]));
    $role->permissions()->attach($permissions->pluck('id'));

    UserBranchRole::factory()->create([
        'user_id' => $user->id,
        'branch_id' => $branch->id,
        'role_id' => $role->id,
    ]);
}

it('renders teller workstation and processes a deposit', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    grantTellerPermissions($user, $branch, ['teller.transaction.create']);

    AccountingPeriod::factory()->create(['branch_id' => $branch->id, 'business_date' => now()->toDateString()]);
    SystemParameter::factory()->create(['param_key' => 'saving.min_balance_wadiah', 'data_type' => ParameterDataType::DECIMAL, 'default_value' => '10000.00', 'current_value' => '10000.00']);

    $cash = CoaAccount::factory()->create(['code' => '1-10-01-02', 'category' => CoaCategory::ASSET, 'normal_balance' => NormalBalance::DEBIT]);
    $liab = CoaAccount::factory()->create(['code' => '2-10-01-02', 'category' => CoaCategory::LIABILITY, 'normal_balance' => NormalBalance::CREDIT]);
    $product = SavingProduct::factory()->create(['deposit_coa_id' => $cash->id, 'liability_coa_id' => $liab->id]);
    $account = SavingAccount::factory()->create(['branch_id' => $branch->id, 'saving_product_id' => $product->id, 'balance' => '0.00']);

    $this->actingAs($user)->withSession(['active_branch_id' => $branch->id]);

    Livewire::test(TellerWorkstation::class)
        ->assertOk()
        ->set('accountId', $account->id)
        ->set('type', 'DEPOSIT')
        ->set('amount', '50000')
        ->set('description', 'Setoran teller')
        ->call('submit')
        ->assertSet('statusMessage', 'Transaksi berhasil.');

    expect($account->fresh()->balance)->toBe('50000.00');
});
