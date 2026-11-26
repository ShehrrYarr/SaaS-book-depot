<?php

use App\Support\Decimal;

/*
| Display helpers for Blade views. Pakistani rupees with Western digit
| grouping; whole-rupee amounts print without decimals.
*/

if (! function_exists('money')) {
    /** "Rs. 1,250" or "Rs. 1,250.50"; null prints an em dash. */
    function money(string|int|float|null $amount, bool $symbol = true): string
    {
        if ($amount === null || $amount === '') {
            return '—';
        }

        $rounded = Decimal::round($amount, 2);
        $negative = Decimal::isNegative($rounded);
        [$whole, $fraction] = array_pad(explode('.', ltrim($rounded, '-')), 2, '00');
        $text = number_format((int) $whole).($fraction !== '00' ? '.'.$fraction : '');

        return ($negative ? '-' : '').($symbol ? 'Rs. ' : '').$text;
    }
}

if (! function_exists('qty')) {
    /** A quantity without trailing zeros, with digit grouping: "1,200", "2.5". */
    function qty(string|int|float|null $quantity): string
    {
        if ($quantity === null || $quantity === '') {
            return '—';
        }

        $trimmed = Decimal::trim(Decimal::round($quantity, 3));
        $negative = str_starts_with($trimmed, '-');
        [$whole, $fraction] = array_pad(explode('.', ltrim($trimmed, '-')), 2, null);

        return ($negative ? '-' : '').number_format((int) $whole).($fraction !== null ? '.'.$fraction : '');
    }
}
