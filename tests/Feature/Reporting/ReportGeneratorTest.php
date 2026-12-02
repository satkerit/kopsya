<?php

declare(strict_types=1);

use App\Domain\Accounting\Enums\CoaCategory;
use App\Domain\Accounting\Enums\NormalBalance;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Accounting\Reports\BalanceSheetService;
use App\Domain\Accounting\Reports\CashFlowService;
use App\Domain\Accounting\Reports\DstChangeService;
use App\Domain\Accounting\Reports\EquityChangeService;
use App\Domain\Accounting\Reports\IncomeStatementService;
use App\Domain\Accounting\Reports\NotesService;
use App\Domain\Accounting\Reports\QardhulHasanFundService;
use App\Domain\Accounting\Reports\ZakatFundService;
use App\Domain\Security\Models\Branch;
use Illuminate\Support\Facades\DB;

it('generates 8 reports and keeps balance sheet balanced', function (): void {
    $branch = Branch::factory()->create();
    $asset = CoaAccount::factory()->create(['code' => '1-00-01-01', 'category' => CoaCategory::ASSET, 'normal_balance' => NormalBalance::DEBIT]);
    $liab = CoaAccount::factory()->create(['code' => '2-00-01-01', 'category' => CoaCategory::LIABILITY, 'normal_balance' => NormalBalance::CREDIT]);
    $dst = CoaAccount::factory()->create(['code' => '3-00-01-01', 'category' => CoaCategory::TEMPORARY_SYIRKAH, 'normal_balance' => NormalBalance::CREDIT]);
    $eq = CoaAccount::factory()->create(['code' => '4-00-01-01', 'category' => CoaCategory::EQUITY, 'normal_balance' => NormalBalance::CREDIT]);

    foreach ([[$asset, '1000.00', '0.00'], [$liab, '0.00', '400.00'], [$dst, '0.00', '300.00'], [$eq, '0.00', '300.00']] as [$coa, $d, $c]) {
        DB::table('branch_coa_balances')->insert([
            'branch_id' => $branch->id, 'coa_id' => $coa->id, 'period_date' => '2026-06-30',
            'opening_balance' => '0.00', 'debit_mutation' => $d, 'credit_mutation' => $c,
            'closing_balance' => bccomp($d, '0.00', 2) === 1 ? $d : $c,
        ]);
    }

    $bs = app(BalanceSheetService::class)->generate($branch->id);
    expect($bs['balanced'])->toBeTrue();

    $consolidated = app(BalanceSheetService::class)->generate(null, true);
    expect($consolidated['balanced'])->toBeTrue();

    expect(app(IncomeStatementService::class)->generate($branch->id))->toBeArray();
    expect(app(CashFlowService::class)->generate($branch->id))->toBeArray();
    expect(app(EquityChangeService::class)->generate($branch->id))->toBeArray();
    expect(app(ZakatFundService::class)->generate($branch->id))->toBeArray();
    expect(app(QardhulHasanFundService::class)->generate($branch->id))->toBeArray();
    expect(app(DstChangeService::class)->generate($branch->id))->toBeArray();
    expect(app(NotesService::class)->generate($branch->id))->toBeArray();
});
