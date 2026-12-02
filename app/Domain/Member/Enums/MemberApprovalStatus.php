<?php

declare(strict_types=1);

namespace App\Domain\Member\Enums;

enum MemberApprovalStatus: string
{
    case DRAFT = 'DRAFT';
    case PENDING_APPROVAL = 'PENDING_APPROVAL';
    case APPROVED = 'APPROVED';
    case REJECTED = 'REJECTED';
}
