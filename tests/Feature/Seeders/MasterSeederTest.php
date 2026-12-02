<?php

declare(strict_types=1);

use App\Domain\Accounting\Enums\NormalBalance;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Parameter\Models\ParameterGroup;
use App\Domain\Parameter\Models\SystemParameter;
use App\Domain\Security\Models\Branch;
use App\Domain\Security\Models\Permission;
use App\Domain\Security\Models\Role;

beforeEach(function (): void {
    $this->seed();
});

it('seeds the head office and one operating branch', function (): void {
    expect(Branch::query()->count())->toBe(2)
        ->and(Branch::query()->where('code', '000')->value('name'))->toBe('Kantor Pusat')
        ->and(Branch::query()->where('code', '001')->value('name'))->toBe('Kantor Cabang Utama');
});

it('seeds every chart-of-accounts row from the blueprint', function (): void {
    expect(CoaAccount::query()->count())->toBe(46)
        ->and(CoaAccount::query()->where('is_header', true)->count())->toBe(8)
        ->and(CoaAccount::query()->where('is_rak', true)->pluck('code')->all())
        ->toEqualCanonicalizing(['1-80-01-00', '2-80-01-00']);

    foreach (['1-00-00-00', '2-00-00-00', '3-00-00-00', '4-00-00-00', '5-00-00-00', '6-00-00-00', '8-00-00-00', '9-00-00-00'] as $head) {
        expect(CoaAccount::query()->where('code', $head)->exists())->toBeTrue();
    }

    expect(CoaAccount::query()->where('code', '1-20-01-99')->value('normal_balance'))
        ->toBe(NormalBalance::CREDIT);
});

it('seeds the seven parameter groups and every documented param_key', function (): void {
    expect(ParameterGroup::query()->count())->toBe(7)
        ->and(SystemParameter::query()->count())->toBe(42);

    $expected = [
        'general.coop_name', 'general.legal_number', 'general.head_office_branch_id',
        'general.fiscal_year_start_month', 'general.working_days',
        'security.password_min_length', 'security.password_expiry_days', 'security.max_login_attempts',
        'security.session_timeout_minutes', 'security.enforce_2fa_approver',
        'security.maker_checker_strict', 'security.ip_whitelist_enabled',
        'sharia.profit_dist_method', 'sharia.tazir_calculation_type', 'sharia.tazir_max_cap',
        'sharia.tazir_target_coa_id', 'sharia.allow_early_settlement_muqassah',
        'sharia.pph_saving_threshold', 'sharia.pph_saving_rate',
        'saving.min_opening_wadiah', 'saving.min_balance_wadiah', 'saving.dormant_inactive_days',
        'saving.auto_rollover_aro_enabled', 'saving.interbranch_max_withdrawal',
        'financing.dpd_kol_1_max', 'financing.dpd_kol_2_max', 'financing.dpd_kol_3_max',
        'financing.ckpn_rate_kol_1', 'financing.ckpn_rate_kol_2', 'financing.ckpn_rate_kol_3',
        'financing.ckpn_rate_kol_4', 'financing.require_collateral_above',
        'accounting.rak_asset_coa_id', 'accounting.rak_liability_coa_id',
        'accounting.shu_current_year_coa_id', 'accounting.allow_backdate_days',
        'accounting.eod_cutoff_time',
        'shu.pct_reserve_fund', 'shu.pct_member_capital', 'shu.pct_member_business',
        'shu.pct_entity_zakat', 'shu.pct_board_bonus',
    ];

    expect(SystemParameter::query()->pluck('param_key')->all())->toEqualCanonicalizing($expected);
});

it('keeps monetary defaults as precise 2-decimal strings', function (): void {
    expect(SystemParameter::query()->where('param_key', 'sharia.tazir_max_cap')->value('current_value'))
        ->toBe('500000.00')
        ->and(SystemParameter::query()->where('param_key', 'saving.min_opening_wadiah')->value('default_value'))
        ->toBe('50000.00');
});

it('allocates the shu percentages to exactly one hundred percent', function (): void {
    $total = SystemParameter::query()
        ->where('param_key', 'like', 'shu.pct_%')
        ->pluck('current_value')
        ->reduce(fn (string $carry, string $value): string => bcadd($carry, $value, 2), '0.00');

    expect($total)->toBe('100.00');
});

it('seeds the seven baseline roles with the super admin locked', function (): void {
    expect(Role::query()->count())->toBe(7)
        ->and(Role::query()->where('code', 'SUPER_ADMIN')->value('is_system_locked'))->toBeTrue()
        ->and(Role::query()->where('code', 'SUPER_ADMIN')->firstOrFail()->permissions()->count())->toBe(Permission::query()->count())
        ->and(Permission::query()->count())->toBe(39);
});

it('is idempotent across repeated seed runs', function (): void {
    $this->seed();

    expect(CoaAccount::query()->count())->toBe(46)
        ->and(SystemParameter::query()->count())->toBe(42)
        ->and(Role::query()->count())->toBe(7)
        ->and(Branch::query()->count())->toBe(2);
});
