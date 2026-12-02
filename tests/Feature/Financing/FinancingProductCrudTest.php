<?php

declare(strict_types=1);

use App\Domain\Financing\Enums\FinancingAkadType;
use App\Domain\Financing\Models\FinancingAccount;
use App\Domain\Financing\Models\FinancingProduct;
use App\Domain\Security\Models\Branch;
use App\Domain\Security\Models\Permission;
use App\Domain\Security\Models\Role;
use App\Domain\Security\Models\UserBranchRole;
use App\Livewire\Financing\ProductForm;
use App\Livewire\Financing\ProductIndex;
use App\Models\User;
use Livewire\Livewire;

function grantFinancingProductPermissions(User $user, Branch $branch, array $codes): void
{
    $role = Role::factory()->create();
    $permissions = collect($codes)->map(fn (string $code) => Permission::factory()->create([
        'module' => 'FINANCING',
        'code' => $code,
    ]));
    $role->permissions()->attach($permissions->pluck('id'));

    UserBranchRole::factory()->create([
        'user_id' => $user->id,
        'branch_id' => $branch->id,
        'role_id' => $role->id,
    ]);
}

it('creates and updates financing products', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    grantFinancingProductPermissions($user, $branch, ['financing.product.view', 'financing.product.manage']);

    $this->actingAs($user)->withSession(['active_branch_id' => $branch->id]);

    Livewire::test(ProductForm::class)
        ->call('openForm')
        ->set('code', 'MBH-01')
        ->set('name', 'Murabahah Umum')
        ->set('akadType', FinancingAkadType::MURABAHAH->value)
        ->call('save')
        ->assertHasNoErrors();

    $product = FinancingProduct::query()->where('code', 'MBH-01')->firstOrFail();

    Livewire::test(ProductForm::class)
        ->call('openForm', $product->id)
        ->set('name', 'Murabahah Updated')
        ->call('save')
        ->assertHasNoErrors();

    expect($product->refresh()->name)->toBe('Murabahah Updated');
});

it('prevents changing financing akad when product has accounts', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    grantFinancingProductPermissions($user, $branch, ['financing.product.view', 'financing.product.manage']);

    $product = FinancingProduct::factory()->create([
        'akad_type' => FinancingAkadType::MURABAHAH,
    ]);
    FinancingAccount::factory()->create([
        'branch_id' => $branch->id,
        'financing_product_id' => $product->id,
        'akad_type' => FinancingAkadType::MURABAHAH->value,
    ]);

    $this->actingAs($user)->withSession(['active_branch_id' => $branch->id]);

    Livewire::test(ProductForm::class)
        ->call('openForm', $product->id)
        ->set('akadType', FinancingAkadType::MUSYARAKAH->value)
        ->call('save')
        ->assertHasErrors(['akadType']);
});

it('prevents deleting financing product that has accounts', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    grantFinancingProductPermissions($user, $branch, ['financing.product.view', 'financing.product.manage']);

    $product = FinancingProduct::factory()->create();
    FinancingAccount::factory()->create([
        'branch_id' => $branch->id,
        'financing_product_id' => $product->id,
    ]);

    $this->actingAs($user)->withSession(['active_branch_id' => $branch->id]);

    Livewire::test(ProductIndex::class)
        ->call('delete', $product->id)
        ->assertHasErrors(['deletion']);

    expect(FinancingProduct::query()->whereKey($product->id)->exists())->toBeTrue();
});
