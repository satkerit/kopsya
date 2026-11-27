<?php

declare(strict_types=1);

namespace App\Domain\Security\Enums;

/**
 * Branch tier inside the multi-branch hierarchy (AGENTS.md §1).
 */
enum BranchType: string
{
    case HEAD_OFFICE = 'HEAD_OFFICE';
    case BRANCH = 'BRANCH';
    case SUB_BRANCH = 'SUB_BRANCH';
}
