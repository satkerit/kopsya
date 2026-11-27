<?php

declare(strict_types=1);

use App\Domain\Parameter\Enums\ParameterDataType;
use App\Domain\Parameter\Models\BranchParameterOverride;
use App\Domain\Parameter\Models\ParameterAuditLog;
use App\Domain\Parameter\Models\ParameterGroup;
use App\Domain\Parameter\Models\SystemParameter;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('casts the stored data type to the enum', function (): void {
    $parameter = SystemParameter::factory()->ofType(ParameterDataType::DECIMAL)->create();

    expect($parameter->data_type)->toBe(ParameterDataType::DECIMAL);
});

it('accepts every declared data type', function (): void {
    foreach (ParameterDataType::cases() as $type) {
        SystemParameter::factory()->ofType($type)->create();
    }

    expect(SystemParameter::query()->count())->toBe(count(ParameterDataType::cases()));
});

it('rejects a data type outside the allowed set', function (): void {
    $group = ParameterGroup::factory()->create();

    expect(fn () => DB::table('system_parameters')->insert([
        'group_id' => $group->getKey(),
        'param_key' => 'invalid.type.parameter',
        'label' => 'Tipe Tidak Dikenal',
        'data_type' => 'FLOAT',
        'default_value' => '0',
        'current_value' => '0',
        'is_branch_overridable' => false,
        'requires_maker_checker' => true,
    ]))->toThrow(QueryException::class);
});

it('rejects a duplicate parameter key', function (): void {
    SystemParameter::factory()->keyed('saving.min.deposit')->create();

    expect(fn () => DB::table('system_parameters')->insert([
        'group_id' => ParameterGroup::factory()->create()->getKey(),
        'param_key' => 'saving.min.deposit',
        'label' => 'Duplikat',
        'data_type' => 'STRING',
        'default_value' => '0',
        'current_value' => '0',
        'is_branch_overridable' => false,
        'requires_maker_checker' => true,
    ]))->toThrow(QueryException::class);
});

it('requires maker-checker by default and forbids branch overrides', function (): void {
    $parameter = SystemParameter::factory()->keyed('financing.ta_zir.rate')->create();

    expect($parameter->requires_maker_checker)->toBeTrue()
        ->and($parameter->is_branch_overridable)->toBeFalse();
});

it('resolves the parameter group and the branch override chain', function (): void {
    $group = ParameterGroup::factory()->create(['code' => 'FINANCING']);
    $parameter = SystemParameter::factory()
        ->ofType(ParameterDataType::DECIMAL)
        ->branchOverridable()
        ->create(['group_id' => $group->getKey()]);

    $override = BranchParameterOverride::factory()->create([
        'parameter_id' => $parameter->getKey(),
        'override_value' => '2.50',
    ]);

    expect($parameter->group->code)->toBe('FINANCING')
        ->and($parameter->branchOverrides()->count())->toBe(1)
        ->and($override->parameter->getKey())->toBe($parameter->getKey())
        ->and($override->branch)->not->toBeNull()
        ->and($override->approvedBy)->not->toBeNull();
});

it('rejects a second override for the same branch and parameter', function (): void {
    $override = BranchParameterOverride::factory()->create();

    expect(fn () => DB::table('branch_parameter_overrides')->insert([
        'branch_id' => $override->branch_id,
        'parameter_id' => $override->parameter_id,
        'override_value' => '9.99',
        'approved_by' => $override->approved_by,
    ]))->toThrow(QueryException::class);
});

it('records an immutable audit trail entry', function (): void {
    $log = ParameterAuditLog::factory()->create([
        'old_value' => '0',
        'new_value' => '1.25',
    ]);

    expect($log->created_at)->not->toBeNull()
        ->and($log->parameter)->toBeInstanceOf(SystemParameter::class)
        ->and($log->changedBy)->not->toBeNull()
        ->and($log->approvedBy)->not->toBeNull();
});
