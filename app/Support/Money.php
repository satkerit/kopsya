<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

/**
 * Single gateway for monetary arithmetic.
 *
 * Amounts travel as fixed-point decimal strings — the same representation used by
 * PostgreSQL NUMERIC(18,2) — and are never held as floats. Every operation rounds
 * half-up, away from zero, at the requested scale so the ledger and the reports
 * agree on the cent.
 */
final class Money
{
    /** Default working scale for currency amounts. */
    public const SCALE = 2;

    /** Guard digits kept past the target scale so truncation never decides the rounding. */
    private const GUARD_DIGITS = 4;

    public static function add(string $left, string $right, int $scale = self::SCALE): string
    {
        return self::round(
            bcadd(self::assertNumeric($left), self::assertNumeric($right), self::guardScale($scale)),
            $scale
        );
    }

    public static function sub(string $left, string $right, int $scale = self::SCALE): string
    {
        return self::round(
            bcsub(self::assertNumeric($left), self::assertNumeric($right), self::guardScale($scale)),
            $scale
        );
    }

    public static function mul(string $left, string $right, int $scale = self::SCALE): string
    {
        return self::round(
            bcmul(self::assertNumeric($left), self::assertNumeric($right), self::guardScale($scale)),
            $scale
        );
    }

    public static function div(string $dividend, string $divisor, int $scale = self::SCALE): string
    {
        $dividend = self::assertNumeric($dividend);
        $divisor = self::assertNumeric($divisor);

        if (bccomp($divisor, '0', self::guardScale($scale)) === 0) {
            throw new InvalidArgumentException('Cannot divide a monetary amount by zero.');
        }

        return self::round(bcdiv($dividend, $divisor, self::guardScale($scale)), $scale);
    }

    /**
     * Compare two amounts, returning -1, 0 or 1.
     */
    public static function cmp(string $left, string $right, int $scale = self::SCALE): int
    {
        return bccomp(self::assertNumeric($left), self::assertNumeric($right), $scale);
    }

    /**
     * Round half-up, away from zero: a remainder of exactly half a unit rounds up.
     */
    private static function round(string $value, int $scale): string
    {
        $negative = str_starts_with($value, '-');
        $absolute = ltrim($value, '+-');

        $truncated = bcadd($absolute, '0', $scale);
        $remainder = bcsub($absolute, $truncated, self::guardScale($scale));

        if (bccomp($remainder, self::halfUnit($scale), self::guardScale($scale)) >= 0) {
            $truncated = bcadd($truncated, self::unit($scale), $scale);
        }

        if (! $negative || bccomp($truncated, '0', $scale) === 0) {
            return $truncated;
        }

        return '-'.$truncated;
    }

    /** The smallest representable increment at the given scale, e.g. 0.01 at scale 2. */
    private static function unit(int $scale): string
    {
        return $scale < 1 ? '1' : '0.'.str_repeat('0', $scale - 1).'1';
    }

    /** Half of {@see self::unit()}, the HALF_UP tie-breaking threshold. */
    private static function halfUnit(int $scale): string
    {
        return $scale < 1 ? '0.5' : '0.'.str_repeat('0', $scale).'5';
    }

    private static function guardScale(int $scale): int
    {
        if ($scale < 0) {
            throw new InvalidArgumentException('Scale must not be negative.');
        }

        return $scale + self::GUARD_DIGITS;
    }

    private static function assertNumeric(string $value): string
    {
        if (preg_match('/^-?\d+(\.\d+)?$/', $value) !== 1) {
            throw new InvalidArgumentException("Monetary amount must be a plain decimal, got [{$value}].");
        }

        return $value;
    }
}
