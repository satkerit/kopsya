<?php

declare(strict_types=1);

use App\Domain\Accounting\Enums\CoaCategory;
use App\Domain\Accounting\Enums\NormalBalance;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Accounting\Repositories\JournalRepository;
use App\Domain\Closing\Models\AccountingPeriod;
use App\Domain\Parameter\Enums\ParameterDataType;
use App\Domain\Parameter\Models\SystemParameter;
use App\Domain\Saving\InterBranchSavingService;
use App\Domain\Security\Models\Branch;
use App\Models\User;
use Illuminate\Support\Facades\DB;

it('posts balanced 4-leg RAK journals across two branches', function (): void {
    $executor = Branch::factory()->create();
    $owner = Branch::factory()->create();
    $user = User::factory()->create();
    AccountingPeriod::factory()->create(['branch_id' => $executor->getKey(), 'business_date' => '2026-06-15']);
    AccountingPeriod::factory()->create(['branch_id' => $owner->getKey(), 'business_date' => '2026-06-15']);

    $rakAsset = CoaAccount::factory()->create(['code' => '1-80-01-00', 'name' => 'RAK Aktiva', 'is_rak' => true]);
    $rakLiability = CoaAccount::factory()->create(['code' => '2-80-01-00', 'name' => 'RAK Pasiva', 'category' => CoaCategory::LIABILITY, 'normal_balance' => NormalBalance::CREDIT, 'is_rak' => true]);
    $cash = CoaAccount::factory()->create(['code' => '1-10-01-00', 'name' => 'Kas']);
    $saving = CoaAccount::factory()->create(['code' => '2-10-01-00', 'name' => 'Simpanan', 'category' => CoaCategory::LIABILITY, 'normal_balance' => NormalBalance::CREDIT]);

    SystemParameter::factory()->create(['param_key' => 'accounting.rak_asset_coa_id', 'data_type' => ParameterDataType::COA_ID, 'default_value' => '1-80-01-00', 'current_value' => '1-80-01-00']);
    SystemParameter::factory()->create(['param_key' => 'accounting.rak_liability_coa_id', 'data_type' => ParameterDataType::COA_ID, 'default_value' => '2-80-01-00', 'current_value' => '2-80-01-00']);

    $result = app(InterBranchSavingService::class)->post(
        executorBranchId: $executor->getKey(),
        ownerBranchId: $owner->getKey(),
        amount: '250000.00',
        transactionDate: '2026-06-15',
        executorJournalNumber: 'JV/RAK/2026/000001',
        ownerJournalNumber: 'JV/RAK/2026/000002',
        referenceType: 'SAVING_DEPOSIT',
        referenceId: 1,
        description: 'Setoran lintas cabang',
        createdBy: $user->getKey(),
        executorCounterCoaId: $cash->getKey(),
        ownerCounterCoaId: $saving->getKey(),
    );

    $repo = app(JournalRepository::class);
    $execLines = $repo->detailsFor($result['executor_journal_id'], '2026-06-15');
    $ownerLines = $repo->detailsFor($result['owner_journal_id'], '2026-06-15');

    expect($execLines)->toHaveCount(2)
        ->and($ownerLines)->toHaveCount(2);

    $sum = static fn ($lines, string $col): string => $lines->reduce(fn (string $c, $l) => bcadd($c, (string) $l->{$col}, 2), '0.00');

    expect($sum($execLines, 'debit'))->toBe('250000.00')
        ->and($sum($execLines, 'credit'))->toBe('250000.00')
        ->and($sum($ownerLines, 'debit'))->toBe('250000.00')
        ->and($sum($ownerLines, 'credit'))->toBe('250000.00');

    $rakAssetTotal = (string) DB::table('journal_details')->where('coa_id', $rakAsset->getKey())->sum('debit');
    $rakLiabilityTotal = (string) DB::table('journal_details')->where('coa_id', $rakLiability->getKey())->sum('credit');

    expect($rakAssetTotal)->toBe('250000.00')
        ->and($rakLiabilityTotal)->toBe('250000.00');

    $rakLiabilityLine = $execLines->firstWhere('coa_id', $rakLiability->getKey());
    $rakAssetLine = $ownerLines->firstWhere('coa_id', $rakAsset->getKey());
    expect((string) $rakLiabilityLine->sub_ledger_type)->toBe('RAK_BRANCH')
        ->and((int) $rakLiabilityLine->sub_ledger_id)->toBe($owner->getKey())
        ->and((string) $rakAssetLine->sub_ledger_type)->toBe('RAK_BRANCH')
        ->and((int) $rakAssetLine->sub_ledger_id)->toBe($executor->getKey());
});
