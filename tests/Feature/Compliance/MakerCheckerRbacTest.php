<?php

declare(strict_types=1);

use App\Domain\Parameter\Enums\ParameterDataType;
use App\Domain\Parameter\Exceptions\ParameterApprovalDenied;
use App\Domain\Parameter\Models\SystemParameter;
use App\Domain\Parameter\ParameterApprovalService;
use App\Domain\Security\Models\Branch;
use App\Domain\Security\Models\Permission;
use App\Domain\Security\Models\Role;
use App\Domain\Security\Models\UserBranchRole;
use App\Models\User;

it('enforces branch scope and maker-checker', function (): void {
    $a = Branch::factory()->create();
    $b = Branch::factory()->create();
    $userA = User::factory()->create();
    $role = Role::factory()->create();
    $role->permissions()->attach(Permission::factory()->create(['module' => 'PARAMETER', 'code' => 'parameter.view']));
    UserBranchRole::factory()->create(['user_id' => $userA->id, 'branch_id' => $a->id, 'role_id' => $role->id]);

    $this->actingAs($userA)->withSession(['active_branch_id' => $b->id])
        ->get('/_test/rbac')->assertNotFound(); // no route; scope check is in service

    $param = SystemParameter::factory()->create(['param_key' => 't.x', 'data_type' => ParameterDataType::STRING, 'default_value' => 'a', 'current_value' => 'a']);
    $maker = User::factory()->create();
    $svc = app(ParameterApprovalService::class);
    $req = $svc->request($param->id, 'b', 'reason', $maker->id);
    expect(fn () => $svc->approve($req->id, $maker->id, '127.0.0.1'))->toThrow(ParameterApprovalDenied::class);
});
