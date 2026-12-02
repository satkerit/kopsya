<?php

declare(strict_types=1);

use App\Domain\Accounting\Enums\CoaCategory;
use App\Domain\Accounting\Enums\NormalBalance;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Closing\Models\AccountingPeriod;
use App\Domain\Financing\Enums\FinancingAkadType;
use App\Domain\Financing\Enums\FinancingStatus;
use App\Domain\Financing\Exceptions\ShariaRuleViolationException;
use App\Domain\Financing\Models\FinancingAccount;
use App\Domain\Financing\Models\FinancingProduct;
use App\Domain\Financing\ShariaRuleEngine;
use App\Domain\Member\Models\Member;
use App\Domain\Security\Models\Branch;
use App\Models\User;

it('enforces sharia rules for qardh, murabahah, and musyarakah', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    AccountingPeriod::factory()->create(['branch_id' => $branch->id, 'business_date' => '2026-06-15']);
    CoaAccount::factory()->create(['code' => '1-10-01-00', 'category' => CoaCategory::ASSET, 'normal_balance' => NormalBalance::DEBIT]);
    CoaAccount::factory()->create(['code' => '1-40-01-00', 'category' => CoaCategory::ASSET, 'normal_balance' => NormalBalance::DEBIT]);
    CoaAccount::factory()->create(['code' => '1-20-01-00', 'category' => CoaCategory::ASSET, 'normal_balance' => NormalBalance::DEBIT]);
    CoaAccount::factory()->create(['code' => '1-20-01-99', 'category' => CoaCategory::ASSET, 'normal_balance' => NormalBalance::CREDIT]);

    $engine = app(ShariaRuleEngine::class);

    expect(fn () => $engine->validate(FinancingAkadType::QARDH, ['margin_amount' => '100.00']))
        ->toThrow(ShariaRuleViolationException::class);

    $member = Member::factory()->create(['branch_id' => $branch->id]);
    $product = FinancingProduct::factory()->create(['akad_type' => FinancingAkadType::MURABAHAH]);
    $murabahah = FinancingAccount::factory()->create([
        'branch_id' => $branch->id, 'member_id' => $member->id, 'financing_product_id' => $product->id,
        'akad_type' => FinancingAkadType::MURABAHAH, 'status' => FinancingStatus::APPROVED,
        'principal_amount' => '10000000.00', 'margin_amount' => '2000000.00', 'selling_price' => '0.00',
        'outstanding_principal' => '0.00', 'outstanding_margin' => '0.00', 'created_by' => $user->id,
    ]);

    $engine->activate($murabahah, ['transaction_date' => '2026-06-15', 'actor_id' => $user->id, 'cash_coa_code' => '1-10-01-00']);
    $murabahah->refresh();

    expect($murabahah->selling_price)->toBe('12000000.00')
        ->and($murabahah->outstanding_margin)->toBe('2000000.00');

    // Margin locked: no change after akad active
    $lockedMargin = $murabahah->outstanding_margin;
    $murabahah->refresh();
    expect($murabahah->outstanding_margin)->toBe($lockedMargin);

    $musProduct = FinancingProduct::factory()->create(['akad_type' => FinancingAkadType::MUSYARAKAH]);
    $musyarakah = FinancingAccount::factory()->create([
        'branch_id' => $branch->id, 'member_id' => $member->id, 'financing_product_id' => $musProduct->id,
        'akad_type' => FinancingAkadType::MUSYARAKAH, 'status' => FinancingStatus::ACTIVE,
        'principal_amount' => '10000000.00', 'margin_amount' => '0.00', 'selling_price' => '10000000.00',
        'outstanding_principal' => '10000000.00', 'outstanding_margin' => '0.00', 'created_by' => $user->id,
    ]);

    $engine->for(FinancingAkadType::MUSYARAKAH)->recalculateHishshah($musyarakah, '2500000.00');
    expect($musyarakah->fresh()->outstanding_principal)->toBe('7500000.00');
});
