<?php

declare(strict_types=1);

use App\Domain\Member\Enums\MemberApprovalStatus;
use App\Domain\Member\Enums\MemberStatus;
use App\Domain\Member\Models\Member;
use App\Domain\Security\Models\Branch;
use App\Domain\Security\Models\Permission;
use App\Domain\Security\Models\Role;
use App\Domain\Security\Models\UserBranchRole;
use App\Livewire\Member\MemberForm;
use App\Livewire\Member\MemberIndex;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

function grantMemberPermissions(User $user, Branch $branch, array $codes): void
{
    $role = Role::factory()->create();
    $permissions = collect($codes)->map(fn (string $code) => Permission::factory()->create([
        'module' => 'MEMBER',
        'code' => $code,
    ]));
    $role->permissions()->attach($permissions->pluck('id'));

    UserBranchRole::factory()->create([
        'user_id' => $user->id,
        'branch_id' => $branch->id,
        'role_id' => $role->id,
    ]);
}

function validIndividualPayload(array $overrides = []): array
{
    return array_merge([
        'memberType' => 'INDIVIDUAL',
        'name' => 'Budi Santoso',
        'identityType' => 'E_KTP',
        'nik' => '3201010101010001',
        'identityNumber' => '3201010101010001',
        'identityLifetime' => true,
        'nationality' => 'IDN',
        'birthPlace' => 'Bandung',
        'birthDate' => '1990-01-01',
        'gender' => 'MALE',
        'motherMaidenName' => 'Siti Aminah',
        'maritalStatus' => 'SINGLE',
        'religion' => 'ISLAM',
        'email' => 'budi@example.com',
        'phonePrimary' => '081234567890',
        'addressLegal' => 'Jl. Merdeka No. 1',
        'city' => 'Bandung',
        'province' => 'Jawa Barat',
        'postalCode' => '40111',
        'addressDomicile' => 'Jl. Merdeka No. 1',
        'domicileCity' => 'Bandung',
        'domicileProvince' => 'Jawa Barat',
        'domicilePostalCode' => '40111',
        'occupation' => 'Karyawan',
        'incomeRange' => 'R2M_5M',
        'sourceOfFund' => 'GAJI',
        'purposeOfRelationship' => 'SIMPANAN',
        'npwp' => '123456789012345',
        'isPep' => false,
        'joinDate' => '2026-11-30',
        'declarationAccepted' => true,
        'docKtp' => UploadedFile::fake()->image('ktp.jpg'),
        'docNpwp' => UploadedFile::fake()->image('npwp.jpg'),
        'docSelfie' => UploadedFile::fake()->image('selfie.jpg'),
    ], $overrides);
}

it('lists only members from the active branch', function (): void {
    $branchA = Branch::factory()->create();
    $branchB = Branch::factory()->create();
    $user = User::factory()->create();
    grantMemberPermissions($user, $branchA, ['member.cif.view']);

    Member::factory()->create(['branch_id' => $branchA->id, 'name' => 'Anggota A', 'created_by' => $user->id]);
    Member::factory()->create(['branch_id' => $branchB->id, 'name' => 'Anggota B', 'created_by' => $user->id]);

    $this->actingAs($user)
        ->withSession(['active_branch_id' => $branchA->id]);

    Livewire::test(MemberIndex::class)
        ->assertSee('Anggota A')
        ->assertDontSee('Anggota B');
});

it('creates a member in the active branch', function (): void {
    $branch = Branch::factory()->create(['branch_numeric_code' => '001']);
    $user = User::factory()->create();
    grantMemberPermissions($user, $branch, ['member.cif.view', 'member.cif.create']);

    $this->actingAs($user)
        ->withSession(['active_branch_id' => $branch->id]);

    $payload = validIndividualPayload();

    $component = Livewire::test(MemberForm::class)->call('openForm');
    foreach ($payload as $key => $value) {
        $component->set($key, $value);
    }
    $component->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('member-saved');

    $member = Member::query()->first();
    expect($member)->not->toBeNull()
        ->and($member->name)->toBe('Budi Santoso')
        ->and($member->branch_id)->toBe($branch->id)
        ->and($member->status)->toBe(MemberStatus::CALON_ANGGOTA)
        ->and($member->approval_status)->toBe(MemberApprovalStatus::PENDING_APPROVAL)
        ->and($member->created_by)->toBe($user->id)
        ->and(strlen($member->cif))->toBe(8)
        ->and(str_starts_with($member->cif, '001'))->toBeTrue();
});

it('updates a member without allowing branch change', function (): void {
    $branch = Branch::factory()->create(['branch_numeric_code' => '001']);
    $otherBranch = Branch::factory()->create(['branch_numeric_code' => '002']);
    $user = User::factory()->create();
    grantMemberPermissions($user, $branch, ['member.cif.view', 'member.cif.update']);

    $member = Member::factory()->create([
        'branch_id' => $branch->id,
        'name' => 'Nama Lama',
        'created_by' => $user->id,
        'approval_status' => MemberApprovalStatus::APPROVED,
    ]);

    $this->actingAs($user)
        ->withSession(['active_branch_id' => $branch->id]);

    $payload = validIndividualPayload(['name' => 'Nama Baru', 'nik' => '3201010101010099', 'identityNumber' => '3201010101010099', 'npwp' => '999999999999999']);

    $component = Livewire::test(MemberForm::class)->call('openForm', $member->id);
    foreach ($payload as $key => $value) {
        $component->set($key, $value);
    }
    $component->call('save')
        ->assertHasNoErrors();

    $member->refresh();
    expect($member->name)->toBe('Nama Baru')
        ->and($member->branch_id)->toBe($branch->id)
        ->and($member->approval_status)->toBe(MemberApprovalStatus::PENDING_APPROVAL);
});

it('does not allow updating a member from another branch', function (): void {
    $branchA = Branch::factory()->create();
    $branchB = Branch::factory()->create();
    $user = User::factory()->create();
    grantMemberPermissions($user, $branchA, ['member.cif.view', 'member.cif.update']);

    $member = Member::factory()->create(['branch_id' => $branchB->id, 'created_by' => $user->id]);

    $this->actingAs($user)
        ->withSession(['active_branch_id' => $branchA->id]);

    Livewire::test(MemberForm::class)
        ->call('openForm', $member->id)
        ->assertStatus(404);
});

it('deletes only calon anggota in the active branch', function (): void {
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    grantMemberPermissions($user, $branch, ['member.cif.view', 'member.cif.delete']);

    $member = Member::factory()->create([
        'branch_id' => $branch->id,
        'status' => MemberStatus::CALON_ANGGOTA,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->withSession(['active_branch_id' => $branch->id]);

    Livewire::test(MemberIndex::class)
        ->call('delete', $member->id)
        ->assertHasNoErrors();

    expect(Member::query()->whereKey($member->id)->exists())->toBeFalse();
});

it('rejects cross-branch delete attempt', function (): void {
    $branchA = Branch::factory()->create();
    $branchB = Branch::factory()->create();
    $user = User::factory()->create();
    grantMemberPermissions($user, $branchA, ['member.cif.view', 'member.cif.delete']);

    $member = Member::factory()->create([
        'branch_id' => $branchB->id,
        'status' => MemberStatus::CALON_ANGGOTA,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->withSession(['active_branch_id' => $branchA->id]);

    Livewire::test(MemberIndex::class)
        ->call('delete', $member->id)
        ->assertStatus(404);

    expect(Member::query()->whereKey($member->id)->exists())->toBeTrue();
});
