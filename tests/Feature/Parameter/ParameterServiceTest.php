<?php

declare(strict_types=1);

use App\Domain\Parameter\Enums\ParameterDataType;
use App\Domain\Parameter\Enums\ParameterRequestStatus;
use App\Domain\Parameter\Exceptions\ParameterApprovalDenied;
use App\Domain\Parameter\Exceptions\ParameterNotFound;
use App\Domain\Parameter\Models\BranchParameterOverride;
use App\Domain\Parameter\Models\ParameterAuditLog;
use App\Domain\Parameter\Models\SystemParameter;
use App\Domain\Parameter\ParameterApprovalService;
use App\Domain\Parameter\ParameterService;
use App\Domain\Security\Models\Branch;
use App\Models\User;

/**
 * Seed the five SHU percentage keys that must add up to 100.00.
 */
function seedShuParameters(): void
{
    $defaults = [
        'shu.pct_reserve_fund' => '25.00',
        'shu.pct_member_capital' => '40.00',
        'shu.pct_member_business' => '32.50',
        'shu.pct_entity_zakat' => '2.50',
        'shu.pct_board_bonus' => '0.00',
    ];

    foreach ($defaults as $key => $value) {
        SystemParameter::factory()->keyed($key)->create([
            'data_type' => ParameterDataType::DECIMAL,
            'default_value' => $value,
            'current_value' => $value,
        ]);
    }
}

it('resolves a branch override before the system value', function (): void {
    $parameter = SystemParameter::factory()->branchOverridable()->create([
        'param_key' => 'saving.min_balance_wadiah',
        'data_type' => ParameterDataType::DECIMAL,
        'default_value' => '25000.00',
        'current_value' => '25000.00',
    ]);

    $branch = Branch::factory()->create();

    BranchParameterOverride::factory()->create([
        'parameter_id' => $parameter->id,
        'branch_id' => $branch->id,
        'override_value' => '50000.00',
    ]);

    $service = app(ParameterService::class);

    expect($service->get('saving.min_balance_wadiah'))->toBe('25000.00')
        ->and($service->get('saving.min_balance_wadiah', $branch->id))->toBe('50000.00');
});

it('hands DECIMAL values back as an exact string, never a float', function (): void {
    SystemParameter::factory()->keyed('financing.ckpn_rate_kol_1')->create([
        'data_type' => ParameterDataType::DECIMAL,
        'default_value' => '1.00',
        'current_value' => '1.5',
    ]);

    $value = app(ParameterService::class)->get('financing.ckpn_rate_kol_1');

    expect($value)->toBeString()->toBe('1.50');
});

it('falls back to the caller default when the key is unknown', function (): void {
    expect(app(ParameterService::class)->get('does.not.exist', null, 'fallback'))
        ->toBe('fallback');
});

it('throws when the key is unknown and no default is supplied', function (): void {
    app(ParameterService::class)->get('does.not.exist');
})->throws(ParameterNotFound::class);

it('applies an approved change and records one audit row', function (): void {
    $parameter = SystemParameter::factory()->create([
        'param_key' => 'saving.min_opening_wadiah',
        'data_type' => ParameterDataType::DECIMAL,
        'default_value' => '50000.00',
        'current_value' => '50000.00',
    ]);

    $maker = User::factory()->create();
    $approver = User::factory()->create();
    $service = app(ParameterApprovalService::class);

    $request = $service->request($parameter->id, '75000', 'Naikkan setoran awal', $maker->id);

    expect($request->status)->toBe(ParameterRequestStatus::PENDING);

    $approved = $service->approve($request->id, $approver->id, '127.0.0.1');

    expect($approved->status)->toBe(ParameterRequestStatus::APPROVED)
        ->and($approved->approved_by)->toBe($approver->id);

    expect($parameter->refresh()->current_value)->toBe('75000.00');

    $log = ParameterAuditLog::query()->where('parameter_id', $parameter->id)->sole();

    expect($log->old_value)->toBe('50000.00')
        ->and($log->new_value)->toBe('75000.00')
        ->and($log->reason)->toBe('Naikkan setoran awal')
        ->and($log->changed_by)->toBe($maker->id)
        ->and($log->approved_by)->toBe($approver->id);

    expect(app(ParameterService::class)->get('saving.min_opening_wadiah'))->toBe('75000.00');
});

it('writes an approved branch override instead of the system value', function (): void {
    $parameter = SystemParameter::factory()->branchOverridable()->create([
        'param_key' => 'saving.min_balance_wadiah',
        'data_type' => ParameterDataType::DECIMAL,
        'default_value' => '25000.00',
        'current_value' => '25000.00',
    ]);

    $branch = Branch::factory()->create();
    $maker = User::factory()->create();
    $approver = User::factory()->create();
    $service = app(ParameterApprovalService::class);

    $request = $service->request($parameter->id, '30000', 'Kebijakan cabang', $maker->id, $branch->id);
    $service->approve($request->id, $approver->id, '127.0.0.1');

    expect($parameter->refresh()->current_value)->toBe('25000.00');

    $override = BranchParameterOverride::query()
        ->where('parameter_id', $parameter->id)
        ->where('branch_id', $branch->id)
        ->sole();

    expect($override->override_value)->toBe('30000.00')
        ->and($override->approved_by)->toBe($approver->id);

    expect(app(ParameterService::class)->get('saving.min_balance_wadiah', $branch->id))
        ->toBe('30000.00');
});

it('rejects a SHU change that breaks the 100 percent total', function (): void {
    seedShuParameters();

    $reserve = SystemParameter::query()->where('param_key', 'shu.pct_reserve_fund')->sole();
    $maker = User::factory()->create();

    app(ParameterApprovalService::class)->request($reserve->id, '30.00', 'Rebalance reserve', $maker->id);
})->throws(ParameterApprovalDenied::class);

it('re-validates the SHU total when the checker approves', function (): void {
    seedShuParameters();

    $reserve = SystemParameter::query()->where('param_key', 'shu.pct_reserve_fund')->sole();
    $board = SystemParameter::query()->where('param_key', 'shu.pct_board_bonus')->sole();
    $maker = User::factory()->create();
    $approver = User::factory()->create();
    $service = app(ParameterApprovalService::class);

    // No-op request: totals 100.00 at request time.
    $request = $service->request($reserve->id, '25.00', 'Tidak berubah', $maker->id);

    // Another writer drifts a sibling key before the checker acts.
    $board->forceFill(['current_value' => '5.00'])->save();

    $service->approve($request->id, $approver->id, '127.0.0.1');
})->throws(ParameterApprovalDenied::class);

it('rejects an approver who is the requester', function (): void {
    $parameter = SystemParameter::factory()->create([
        'param_key' => 'security.max_login_attempts',
        'data_type' => ParameterDataType::INTEGER,
        'default_value' => '3',
        'current_value' => '3',
    ]);

    $user = User::factory()->create();
    $service = app(ParameterApprovalService::class);

    $request = $service->request($parameter->id, '5', 'Perketat login', $user->id);
    $service->approve($request->id, $user->id, '127.0.0.1');
})->throws(ParameterApprovalDenied::class);

it('refuses to re-process a request that is already decided', function (): void {
    $parameter = SystemParameter::factory()->create([
        'param_key' => 'security.max_login_attempts',
        'data_type' => ParameterDataType::INTEGER,
        'default_value' => '3',
        'current_value' => '3',
    ]);

    $maker = User::factory()->create();
    $approver = User::factory()->create();
    $service = app(ParameterApprovalService::class);

    $request = $service->request($parameter->id, '5', 'Perketat login', $maker->id);
    $service->approve($request->id, $approver->id, '127.0.0.1');
    $service->approve($request->id, User::factory()->create()->id, '127.0.0.1');
})->throws(ParameterApprovalDenied::class);

it('rejects a request without mutating the parameter or writing an audit row', function (): void {
    $parameter = SystemParameter::factory()->create([
        'param_key' => 'security.max_login_attempts',
        'data_type' => ParameterDataType::INTEGER,
        'default_value' => '3',
        'current_value' => '3',
    ]);

    $maker = User::factory()->create();
    $reviewer = User::factory()->create();
    $service = app(ParameterApprovalService::class);

    $request = $service->request($parameter->id, '5', 'Perketat login', $maker->id);
    $rejected = $service->reject($request->id, $reviewer->id, 'Belum diperlukan');

    expect($rejected->status)->toBe(ParameterRequestStatus::REJECTED)
        ->and($rejected->rejection_reason)->toBe('Belum diperlukan')
        ->and($parameter->refresh()->current_value)->toBe('3')
        ->and(ParameterAuditLog::query()->count())->toBe(0);
});

it('refuses a branch override on a parameter that is not branch overridable', function (): void {
    $parameter = SystemParameter::factory()->create([
        'param_key' => 'security.max_login_attempts',
        'data_type' => ParameterDataType::INTEGER,
        'default_value' => '3',
        'current_value' => '3',
        'is_branch_overridable' => false,
    ]);

    $branch = Branch::factory()->create();
    $maker = User::factory()->create();

    app(ParameterApprovalService::class)->request($parameter->id, '5', 'Perketat login', $maker->id, $branch->id);
})->throws(ParameterApprovalDenied::class);

it('rejects a value that does not match the parameter data type', function (): void {
    $parameter = SystemParameter::factory()->create([
        'param_key' => 'security.max_login_attempts',
        'data_type' => ParameterDataType::INTEGER,
        'default_value' => '3',
        'current_value' => '3',
    ]);

    $maker = User::factory()->create();

    app(ParameterApprovalService::class)->request($parameter->id, 'three', 'Bukan angka', $maker->id);
})->throws(ParameterApprovalDenied::class);
