<?php

declare(strict_types=1);

use App\Domain\Accounting\Enums\CoaCategory;
use App\Domain\Accounting\Enums\NormalBalance;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Closing\Models\AccountingPeriod;
use App\Domain\Financing\Enums\FinancingAkadType;
use App\Domain\Financing\Enums\FinancingStatus;
use App\Domain\Financing\Models\FinancingAccount;
use App\Domain\Financing\Models\FinancingProduct;
use App\Domain\Member\Models\Member;
use App\Domain\Security\Models\Branch;
use App\Domain\Security\Models\Permission;
use App\Domain\Security\Models\Role;
use App\Domain\Security\Models\UserBranchRole;
use App\Livewire\Financing\ApprovalQueue;
use App\Livewire\Financing\DisbursementForm;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/**
 * @param  list<string>  $permissionCodes
 */
function grantFinancing(User $user, Branch $branch, array $permissionCodes, string $approvalLimit = '0.00'): void
{
    $role = Role::factory()->withApprovalLimit($approvalLimit)->create();

    foreach ($permissionCodes as $code) {
        $role->permissions()->attach(Permission::factory()->create([
            'module' => 'FINANCING',
            'code' => $code,
        ]));
    }

    UserBranchRole::factory()->create([
        'user_id' => $user->id,
        'branch_id' => $branch->id,
        'role_id' => $role->id,
    ]);
}

function financingAccountFor(Branch $branch, User $maker, string $principal = '10000000.00'): FinancingAccount
{
    $product = FinancingProduct::factory()->create(['akad_type' => FinancingAkadType::MURABAHAH]);

    return FinancingAccount::factory()->create([
        'branch_id' => $branch->id,
        'member_id' => Member::factory()->create(['branch_id' => $branch->id])->id,
        'financing_product_id' => $product->id,
        'akad_type' => FinancingAkadType::MURABAHAH,
        'status' => FinancingStatus::SUBMITTED,
        'principal_amount' => $principal,
        'margin_amount' => '2000000.00',
        'selling_price' => '0.00',
        'outstanding_principal' => $principal,
        'outstanding_margin' => '2000000.00',
        'created_by' => $maker->id,
    ]);
}

it('rejects a maker approving their own financing application', function (): void {
    $branch = Branch::factory()->create();
    $maker = User::factory()->create();
    grantFinancing($maker, $branch, ['financing.application.create', 'financing.application.approve'], '20000000.00');
    $account = financingAccountFor($branch, $maker);

    $this->actingAs($maker)->withSession(['active_branch_id' => $branch->id]);

    Livewire::test(ApprovalQueue::class)->call('approve', $account->id)->assertForbidden();

    expect($account->fresh()->status)->toBe(FinancingStatus::SUBMITTED);
});

it('rejects an approval above the approver role limit', function (): void {
    $branch = Branch::factory()->create();
    $maker = User::factory()->create();
    $approver = User::factory()->create();
    grantFinancing($approver, $branch, ['financing.application.approve'], '5000000.00');
    $account = financingAccountFor($branch, $maker, '10000000.00');

    $this->actingAs($approver)->withSession(['active_branch_id' => $branch->id]);

    Livewire::test(ApprovalQueue::class)->call('approve', $account->id)->assertForbidden();

    expect($account->fresh()->status)->toBe(FinancingStatus::SUBMITTED);
});

it('approves an application within limit by a different user', function (): void {
    $branch = Branch::factory()->create();
    $maker = User::factory()->create();
    $approver = User::factory()->create();
    grantFinancing($approver, $branch, ['financing.application.approve'], '15000000.00');
    $account = financingAccountFor($branch, $maker);
    AccountingPeriod::factory()->create(['branch_id' => $branch->id, 'business_date' => now()->toDateString()]);

    $this->actingAs($approver)->withSession(['active_branch_id' => $branch->id]);

    Livewire::test(ApprovalQueue::class)->call('approve', $account->id)->assertOk();

    expect($account->fresh()->status)->toBe(FinancingStatus::APPROVED)
        ->and((int) $account->fresh()->approved_by)->toBe($approver->id);
});

it('approves a batch and skips applications outside the approver limit', function (): void {
    $branch = Branch::factory()->create();
    $maker = User::factory()->create();
    $approver = User::factory()->create();
    grantFinancing($approver, $branch, ['financing.application.approve'], '5000000.00');

    $withinLimit = financingAccountFor($branch, $maker, '3000000.00');
    $aboveLimit = financingAccountFor($branch, $maker, '10000000.00');

    $this->actingAs($approver)->withSession(['active_branch_id' => $branch->id]);

    Livewire::test(ApprovalQueue::class)
        ->set('selectedIds', [$withinLimit->id, $aboveLimit->id])
        ->call('bulkApprove')
        ->assertOk();

    expect($withinLimit->fresh()->status)->toBe(FinancingStatus::APPROVED)
        ->and($aboveLimit->fresh()->status)->toBe(FinancingStatus::SUBMITTED);
});

it('posts the PSAK procurement and akad journals when disbursing', function (): void {
    $branch = Branch::factory()->create();
    $maker = User::factory()->create();
    $disburser = User::factory()->create();
    grantFinancing($disburser, $branch, ['financing.disbursement.create']);

    AccountingPeriod::factory()->create(['branch_id' => $branch->id, 'business_date' => now()->toDateString()]);
    CoaAccount::factory()->create(['code' => '1-10-01-00', 'category' => CoaCategory::ASSET, 'normal_balance' => NormalBalance::DEBIT]);
    CoaAccount::factory()->create(['code' => '1-40-01-00', 'category' => CoaCategory::ASSET, 'normal_balance' => NormalBalance::DEBIT]);
    CoaAccount::factory()->create(['code' => '1-20-01-00', 'category' => CoaCategory::ASSET, 'normal_balance' => NormalBalance::DEBIT]);
    CoaAccount::factory()->create(['code' => '1-20-01-99', 'category' => CoaCategory::ASSET, 'normal_balance' => NormalBalance::CREDIT]);

    $account = financingAccountFor($branch, $maker);
    $account->update(['status' => FinancingStatus::APPROVED->value, 'approved_by' => $maker->id]);

    $this->actingAs($disburser)->withSession(['active_branch_id' => $branch->id]);

    Livewire::test(DisbursementForm::class)->call('disburse', $account->id)->assertOk();

    $account->refresh();
    expect($account->status)->toBe(FinancingStatus::ACTIVE)
        ->and($account->selling_price)->toBe('12000000.00')
        ->and($account->outstanding_principal)->toBe('10000000.00')
        ->and($account->outstanding_margin)->toBe('2000000.00');

    $journals = DB::table('journal_headers')
        ->where('reference_id', $account->id)
        ->orderBy('id')
        ->get(['reference_type', 'total_debit', 'total_credit']);

    expect($journals)->toHaveCount(2)
        ->and($journals->pluck('reference_type')->all())->toBe(['FINANCING_PROCUREMENT', 'FINANCING_AKAD'])
        ->and($journals->every(fn ($j): bool => bccomp((string) $j->total_debit, (string) $j->total_credit, 2) === 0))->toBeTrue();
});
