<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\QueryException;

final class DbConstraint
{
    public static function isForeignKeyViolation(QueryException $e): bool
    {
        return $e->getCode() === '23503';
    }

    public static function isUniqueViolation(QueryException $e): bool
    {
        return $e->getCode() === '23505';
    }
}
