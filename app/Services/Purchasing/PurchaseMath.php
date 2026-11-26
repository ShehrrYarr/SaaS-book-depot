<?php

namespace App\Services\Purchasing;

use App\Support\Decimal;

/**
 * Bill arithmetic shared by the bill form (live totals) and
 * RecordPurchaseBill (what's saved), so the two always agree.
 */
final class PurchaseMath
{
    /** A line's total: quantity × cost, less its discount %, to the paisa. */
    public static function lineTotal(string|int|null $quantity, string|int|null $unitCost, string|int|null $discountPercent = '0'): string
    {
        $gross = Decimal::mul($quantity, $unitCost);
        $percent = Decimal::of($discountPercent === '' ? '0' : $discountPercent);

        return Decimal::round(Decimal::sub($gross, Decimal::div(Decimal::mul($gross, $percent), 100)), 2);
    }

    /**
     * Totals for a whole bill, and each line's landed total: the line's share
     * of (subtotal − discount + other charges), spread by value (or by
     * quantity when every line is free).
     *
     * @param  list<array{quantity: string, unit_cost: string, discount_percent?: ?string}>  $lines
     * @return array{subtotal: string, discount: string, other_charges: string, total: string, lines: list<array{line_total: string, landed_total: string}>}
     */
    public static function bill(array $lines, string|int|null $discount = '0', string|int|null $otherCharges = '0'): array
    {
        $discount = Decimal::round($discount === '' ? '0' : $discount, 2);
        $otherCharges = Decimal::round($otherCharges === '' ? '0' : $otherCharges, 2);

        $totals = array_map(fn (array $line) => self::lineTotal($line['quantity'], $line['unit_cost'], $line['discount_percent'] ?? '0'), $lines);
        $subtotal = Decimal::sum($totals);
        $total = Decimal::round(Decimal::add(Decimal::sub($subtotal, $discount), $otherCharges), 2);
        $quantities = Decimal::sum(array_map(fn (array $line) => Decimal::of($line['quantity']), $lines));

        $result = [];
        foreach ($totals as $i => $lineTotal) {
            $landed = match (true) {
                Decimal::isPositive($subtotal) => Decimal::div(Decimal::mul($lineTotal, $total), $subtotal),
                Decimal::isPositive($quantities) => Decimal::div(Decimal::mul($lines[$i]['quantity'], $total), $quantities),
                default => '0',
            };
            $result[] = ['line_total' => $lineTotal, 'landed_total' => $landed];
        }

        return [
            'subtotal' => Decimal::round($subtotal, 2),
            'discount' => $discount,
            'other_charges' => $otherCharges,
            'total' => $total,
            'lines' => $result,
        ];
    }
}
