<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Exact decimal arithmetic for money and quantities (bcmath), so totals
 * never pick up float rounding errors. Values are numeric strings, as
 * Eloquent's decimal casts return them.
 */
final class Decimal
{
    /** Working precision for intermediate results. */
    public const SCALE = 6;

    public static function of(string|int|float|null $value): string
    {
        if ($value === null || $value === '') {
            return '0';
        }

        if (is_float($value)) {
            $value = sprintf('%.'.self::SCALE.'F', $value);
        }

        $value = trim((string) $value);

        if (! is_numeric($value) || stripos($value, 'e') !== false) {
            throw new InvalidArgumentException("Not a decimal number: {$value}");
        }

        return $value;
    }

    public static function add(string|int|float|null $a, string|int|float|null $b): string
    {
        return bcadd(self::of($a), self::of($b), self::SCALE);
    }

    public static function sub(string|int|float|null $a, string|int|float|null $b): string
    {
        return bcsub(self::of($a), self::of($b), self::SCALE);
    }

    public static function mul(string|int|float|null $a, string|int|float|null $b): string
    {
        return bcmul(self::of($a), self::of($b), self::SCALE);
    }

    public static function div(string|int|float|null $a, string|int|float|null $b): string
    {
        if (self::isZero($b)) {
            throw new InvalidArgumentException('Division by zero.');
        }

        return bcdiv(self::of($a), self::of($b), self::SCALE);
    }

    public static function cmp(string|int|float|null $a, string|int|float|null $b): int
    {
        return bccomp(self::of($a), self::of($b), self::SCALE);
    }

    public static function isZero(string|int|float|null $value): bool
    {
        return self::cmp($value, 0) === 0;
    }

    public static function isNegative(string|int|float|null $value): bool
    {
        return self::cmp($value, 0) < 0;
    }

    public static function isPositive(string|int|float|null $value): bool
    {
        return self::cmp($value, 0) > 0;
    }

    public static function negate(string|int|float|null $value): string
    {
        return bcmul(self::of($value), '-1', self::SCALE);
    }

    public static function abs(string|int|float|null $value): string
    {
        return self::isNegative($value) ? self::negate($value) : bcadd(self::of($value), '0', self::SCALE);
    }

    /** Round half away from zero to the given number of decimal places. */
    public static function round(string|int|float|null $value, int $places = 2): string
    {
        $value = self::of($value);
        $half = '0.'.str_repeat('0', $places).'5';

        return self::isNegative($value)
            ? bcsub($value, $half, $places)
            : bcadd($value, $half, $places);
    }

    /** @param  iterable<string|int|float|null>  $values */
    public static function sum(iterable $values): string
    {
        $total = '0';
        foreach ($values as $value) {
            $total = self::add($total, $value);
        }

        return $total;
    }

    /** Drop trailing zeros: "12.500" → "12.5", "3.000" → "3". */
    public static function trim(string|int|float|null $value): string
    {
        $value = self::of($value);

        if (str_contains($value, '.')) {
            $value = rtrim(rtrim($value, '0'), '.');
        }

        return $value === '-0' || $value === '' ? '0' : $value;
    }
}
