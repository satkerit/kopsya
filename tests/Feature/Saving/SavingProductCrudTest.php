<?php

declare(strict_types=1);

use App\Domain\Accounting\Enums\CoaCategory;
use App\Domain\Accounting\Enums\NormalBalance;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Saving\Enums\SavingAkadType;
use App\Domain\Saving\Models\SavingAccount;
use App\Domain\Saving\Models\SavingProduct;
use App\Domain\Security\Models\Branch;
use App\Domain\Security\Models\Permission;
use App\Domain\Security\Models\Role;
use App\Domain\Security\Models\UserBranchRole;
use App\Livewire\Saving\ProductForm;
use App\Livewire\Saving\ProductIndex;
use App\Models\User;
use Livewire\Livewire;

function grantSavingProductPermissions(User $user, Branch $branch, array $codes): void
{
    $role = Role::factory()->create();
    $permissions = collect($codes)->map(fn (string $code) => Permission::factory()->create([
        'module' => 'SAVING',
        'code' => $code,
    ]));
    $role->permissions()->attach($permissions->pluck('id'));

    UserBranchRole::factory()->create([
        'user_id' => $user->id,
        'branch_id' => $branch->id,
        'role_id' => $role->id,
    ]);
}

function savingCoas(): array
{
    return [
        'deposit' => CoaAccount::factory()->create([
            'code' => '1-10-01-01',
            'category' => CoaCategory::ASSET,
            'normal_balance' => NormalBalance::DEBIT,
            'is_header' => false,
        ]),
        'liability' => CoaAccount::factory()->create([
            'code' => '2-10-01-01',
            'category' => CoaCategory::LIABILITY,
            'normal_balance' => NormalBalance::CREDIT,
            'is_header' => false,
        ]),
    ];
}

it('creates a saving product with valid COA categories', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    grantSavingProductPermissions($user, $branch, ['saving.product.view', 'saving.product.manage']);
    $coas = savingCoas();

    $this->actingAs($user)->withSession(['active_branch_id' => $branch->id]);

    Livewire::test(ProductForm::class)
        ->call('openForm')
        ->set('code', 'WAD-01')
        ->set('name', 'Wadiah Harian')
        ->set('akadType', SavingAkadType::WADIAH->value)
        ->set('depositCoaId', (string) $coas['deposit']->id)
        ->set('liabilityCoaId', (string) $coas['liability']->id)
        ->call('save')
        ->assertHasNoErrors();

    expect(SavingProduct::query()->where('code', 'WAD-01')->exists())->toBeTrue();
});

it('rejects saving product when deposit COA is not an asset postable account', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    grantSavingProductPermissions($user, $branch, ['saving.product.view', 'saving.product.manage']);
    $coas = savingCoas();
    $wrongCoa = CoaAccount::factory()->create([
        'code' => '5-10-01-01',
        'category' => CoaCategory::REVENUE,
        'normal_balance' => NormalBalance::CREDIT,
        'is_header' => false,
    ]);

    $this->actingAs($user)->withSession(['active_branch_id' => $branch->id]);

    Livewire::test(ProductForm::class)
        ->call('openForm')
        ->set('code', 'WAD-02')
        ->set('name', 'Invalid')
        ->set('akadType', SavingAkadType::WADIAH->value)
        ->set('depositCoaId', (string) $wrongCoa->id)
        ->set('liabilityCoaId', (string) $coas['liability']->id)
        ->call('save')
        ->assertHasErrors(['depositCoaId']);

    expect(SavingProduct::query()->where('code', 'WAD-02')->exists())->toBeFalse();
});

it('prevents changing akad and nisbah when saving product has accounts', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    grantSavingProductPermissions($user, $branch, ['saving.product.view', 'saving.product.manage']);
    $coas = savingCoas();

    $product = SavingProduct::factory()->create([
        'code' => 'MUD-01',
        'akad_type' => SavingAkadType::MUDHARABAH_MUTLAQAH,
        'nisbah_member' => '60.00',
        'nisbah_coop' => '40.00',
        'deposit_coa_id' => $coas['deposit']->id,
        'liability_coa_id' => $coas['liability']->id,
    ]);

    SavingAccount::factory()->create([
        'branch_id' => $branch->id,
        'saving_product_id' => $product->id,
    ]);

    $this->actingAs($user)->withSession(['active_branch_id' => $branch->id]);

    Livewire::test(ProductForm::class)
        ->call('openForm', $product->id)
        ->set('akadType', SavingAkadType::WADIAH->value)
        ->set('nisbahMember', '')
        ->set('nisbahCoop', '')
        ->call('save')
        ->assertHasErrors(['akadType']);

    $product->refresh();
    expect($product->akad_type)->toBe(SavingAkadType::MUDHARABAH_MUTLAQAH);
});

it('prevents deleting saving product that has accounts', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    grantSavingProductPermissions($user, $branch, ['saving.product.view', 'saving.product.manage']);
    $coas = savingCoas();

    $product = SavingProduct::factory()->create([
        'deposit_coa_id' => $coas['deposit']->id,
        'liability_coa_id' => $coas['liability']->id,
    ]);
    SavingAccount::factory()->create(['branch_id' => $branch->id, 'saving_product_id' => $product->id]);

    $this->actingAs($user)->withSession(['active_branch_id' => $branch->id]);

    Livewire::test(ProductIndex::class)
        ->call('delete', $product->id)
        ->assertHasErrors(['deletion']);

    expect(SavingProduct::query()->whereKey($product->id)->exists())->toBeTrue();
});
