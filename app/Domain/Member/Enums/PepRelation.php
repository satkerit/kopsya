<?php

declare(strict_types=1);

namespace App\Domain\Member\Enums;

enum PepRelation: string
{
    case SELF = 'SELF';
    case IMMEDIATE_FAMILY = 'IMMEDIATE_FAMILY';
    case CLOSE_ASSOCIATE = 'CLOSE_ASSOCIATE';
}
