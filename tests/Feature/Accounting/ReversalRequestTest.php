<?php

declare(strict_types=1);

use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Accounting\Repositories\JournalRepository;
use App\Domain\Closing\Models\AccountingPeriod;
use App\Domain\Security\Models\Branch;
use App\Domain\Security\Models\Permission;
use App\Domain\Security\Models\Role;
use App\Domain\Security\Models\UserBranchRole;
use App\Livewire\Accounting\ReversalRequestForm;
use App\Models\User;
use Livewire\Livewire;

function grantAccountingReverse(User $user, Branch $branch, string $code): void
{
    $role = Role::factory()->create();
    $role->permissions()->attach(Permission::factory()->create(['module' => 'ACCOUNTING', 'code' => $code]));
    UserBranchRole::factory()->create(['user_id' => $user->id, 'branch_id' => $branch->id, 'role_id' => $role->id]);
}

it('validates reason and creates reversal through the form', function (): void {
    $maker = User::factory()->create();
    $approver = User::factory()->create();
    $branch = Branch::factory()->create();
    grantAccountingReverse($maker, $branch, 'accounting.journal.reverse.approve');
    AccountingPeriod::factory()->create(['branch_id' => $branch->id, 'business_date' => '2026-06-15']);

    $repo = app(JournalRepository::class);
    $headerId = $repo->createHeader([
        'journal_number' => 'JV/2026/000010',
        'branch_id' => $branch->id,
        'transaction_date' => '2026-06-15',
        'reference_type' => 'MANUAL',
        'reference_id' => 1,
        'description' => 'Tes',
        'total_debit' => '100.00',
        'total_credit' => '100.00',
        'created_by' => $maker->id,
        'approved_by' => null,
    ]);
    $repo->createDetails([
        ['journal_header_id' => $headerId, 'transaction_date' => '2026-06-15', 'coa_id' => CoaAccount::factory()->create()->id, 'debit' => '100.00', 'credit' => '0.00'],
        ['journal_header_id' => $headerId, 'transaction_date' => '2026-06-15', 'coa_id' => CoaAccount::factory()->create()->id, 'debit' => '0.00', 'credit' => '100.00'],
    ]);

    $this->actingAs($maker)->withSession(['active_branch_id' => $branch->id]);

    Livewire::test(ReversalRequestForm::class, ['journal' => $headerId, 'date' => '2026-06-15'])
        ->set('reason', 'pendek')
        ->set('approverId', (string) $approver->id)
        ->call('submit')
        ->assertHasErrors(['reason']);

    Livewire::test(ReversalRequestForm::class, ['journal' => $headerId, 'date' => '2026-06-15'])
        ->set('reason', 'Kesalahan input nominal')
        ->set('approverId', (string) $approver->id)
        ->call('submit')
        ->assertHasNoErrors()
        ->assertRedirect(route('accounting.journals'));

    expect((bool) $repo->findHeader($headerId, '2026-06-15')->is_reversed)->toBeTrue();
});
