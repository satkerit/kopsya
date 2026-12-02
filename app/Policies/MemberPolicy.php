<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Member\Enums\MemberApprovalStatus;
use App\Domain\Member\Enums\MemberStatus;
use App\Domain\Member\Models\Member;
use App\Domain\Security\ScopeAwareRbacService;
use App\Http\Middleware\EnsureActiveBranchSelected;
use App\Models\User;

/**
 * Scope-aware gate for member (CIF) management.
 */
final class MemberPolicy
{
    public function __construct(private readonly ScopeAwareRbacService $rbac) {}

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'member.cif.view');
    }

    public function viewSensitive(User $user, ?Member $member = null): bool
    {
        if ($member !== null) {
            return $this->allowsForMember($user, $member, 'member.cif.view_sensitive');
        }

        return $this->allows($user, 'member.cif.view_sensitive');
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'member.cif.create');
    }

    public function update(User $user, Member $member): bool
    {
        return $this->allowsForMember($user, $member, 'member.cif.update');
    }

    public function approve(User $user, Member $member): bool
    {
        $branchId = $this->activeBranchId();
        $sameBranch = $branchId > 0 && (int) $member->branch_id === $branchId;
        $canApprove = $this->allows($user, 'member.cif.approve');
        $crossBranch = $this->allows($user, 'security.cross_branch.approve');

        return $member->approval_status === MemberApprovalStatus::PENDING_APPROVAL
            && (($sameBranch && $canApprove) || $crossBranch);
    }

    public function delete(User $user, Member $member): bool
    {
        return $member->status === MemberStatus::CALON_ANGGOTA
            && $this->allowsForMember($user, $member, 'member.cif.delete');
    }

    public function activate(User $user, Member $member): bool
    {
        return $member->status === MemberStatus::CALON_ANGGOTA
            && $member->approval_status === MemberApprovalStatus::APPROVED
            && $this->allowsForMember($user, $member, 'member.cif.update');
    }

    private function allows(User $user, string $permissionCode): bool
    {
        $branchId = $this->activeBranchId();

        return $branchId > 0
            && $this->rbac->allows((int) $user->getKey(), $branchId, $permissionCode);
    }

    private function allowsForMember(User $user, Member $member, string $permissionCode): bool
    {
        $branchId = $this->activeBranchId();

        return $branchId > 0
            && (int) $member->branch_id === $branchId
            && $this->rbac->allows((int) $user->getKey(), $branchId, $permissionCode);
    }

    private function activeBranchId(): int
    {
        return (int) session(EnsureActiveBranchSelected::SESSION_KEY);
    }
}
