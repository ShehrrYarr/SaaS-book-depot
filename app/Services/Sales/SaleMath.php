<?php

namespace App\Services\Sales;

use App\Support\Decimal;
use InvalidArgumentException;

/**
 * Totals for sales, quotations and orders. The till repeats exactly the same
 * steps in JavaScript (resources/assets/js/bookdepot/pos.js, PosMath), so
 * what the cashier sees is what gets saved; keep the two in step.
 *
 * Everything is worked out in whole paisa, rounding half up:
 *  1. each line: quantity × price, to the paisa, less its own discount;
 *  2. the bill discount is shared over the lines by value (largest
 *     remainder, so the shares add up exactly and none goes below zero);
 *  3. tax per line on what's left: added on top, or taken out of the price
 *     when the shop's prices include tax.
 */
final class SaleMath
{
    /**
     * @param  list<array{quantity: string|int, unit_price: string|int, discount?: string|int|null, tax_rate?: string|int|null}>  $lines
     * @return array{subtotal: string, discount: string, tax: string, total: string, gross: string,
     *               lines: list<array{gross: string, discount: string, line_total: string, discount_share: string, tax_rate: string, tax_amount: string, net_amount: string}>}
     */
    public static function totals(array $lines, string|int|null $billDiscount = '0', bool $inclusive = false): array
    {
        $rows = [];
        foreach ($lines as $line) {
            $gross = self::paisa(Decimal::mul($line['quantity'], $line['unit_price']));
            $discount = self::paisa($line['discount'] ?? '0');
            if (bccomp($discount, '0') < 0 || bccomp($discount, $gross) > 0) {
                throw new InvalidArgumentException('A line’s discount can’t be more than the line.');
            }
            $rate = self::basisPoints($line['tax_rate'] ?? '0');
            $rows[] = ['gross' => $gross, 'discount' => $discount, 'line_total' => bcsub($gross, $discount), 'rate' => $rate];
        }

        $subtotal = array_reduce($rows, fn (string $sum, array $row) => bcadd($sum, $row['line_total']), '0');
        $billDiscount = self::paisa($billDiscount ?? '0');
        if (bccomp($billDiscount, '0') < 0 || bccomp($billDiscount, $subtotal) > 0) {
            throw new InvalidArgumentException('The discount can’t be more than the bill.');
        }

        $shares = self::share($billDiscount, array_column($rows, 'line_total'));

        $result = [];
        $tax = '0';
        $gross = '0';
        foreach ($rows as $i => $row) {
            $taxable = bcsub($row['line_total'], $shares[$i]);
            $lineTax = $inclusive
                ? self::roundDiv(bcmul($taxable, $row['rate']), bcadd('10000', $row['rate']))
                : self::roundDiv(bcmul($taxable, $row['rate']), '10000');
            $tax = bcadd($tax, $lineTax);
            $gross = bcadd($gross, $row['gross']);

            $result[] = [
                'gross' => self::rupees($row['gross']),
                'discount' => self::rupees($row['discount']),
                'line_total' => self::rupees($row['line_total']),
                'discount_share' => self::rupees($shares[$i]),
                'tax_rate' => bcdiv($row['rate'], '100', 2),
                'tax_amount' => self::rupees($lineTax),
                'net_amount' => self::rupees($inclusive ? bcsub($taxable, $lineTax) : $taxable),
            ];
        }

        $afterDiscount = bcsub($subtotal, $billDiscount);

        return [
            'gross' => self::rupees($gross),
            'subtotal' => self::rupees($subtotal),
            'discount' => self::rupees($billDiscount),
            'tax' => self::rupees($tax),
            'total' => self::rupees($inclusive ? $afterDiscount : bcadd($afterDiscount, $tax)),
            'lines' => $result,
        ];
    }

    /**
     * A discount typed as an amount ("50") or a percentage ("10%") of $base,
     * as rupees to the paisa. Blank is zero.
     */
    public static function discountFrom(?string $input, string|int $base): string
    {
        $input = trim((string) $input);
        if ($input === '') {
            return '0.00';
        }

        if (str_ends_with($input, '%')) {
            $percent = trim(substr($input, 0, -1));
            if (! is_numeric($percent)) {
                throw new InvalidArgumentException('Enter a discount like 50 or 10%.');
            }

            return self::rupees(self::roundDiv(bcmul(self::paisa($base), self::basisPoints($percent)), '10000'));
        }

        if (! is_numeric($input)) {
            throw new InvalidArgumentException('Enter a discount like 50 or 10%.');
        }

        return Decimal::round($input, 2);
    }

    /**
     * Shares $amount (paisa) over $weights (paisa) in proportion, by largest
     * remainder: the shares add up to $amount exactly and each is at most its
     * weight (when $amount ≤ the total weight).
     *
     * @param  list<string>  $weights
     * @return list<string>
     */
    public static function share(string $amount, array $weights): array
    {
        $total = array_reduce($weights, fn (string $sum, string $weight) => bcadd($sum, $weight), '0');

        if (bccomp($amount, '0') === 0 || bccomp($total, '0') === 0) {
            return array_fill(0, count($weights), '0');
        }

        $shares = [];
        $remainders = [];
        $given = '0';
        foreach ($weights as $i => $weight) {
            $product = bcmul($amount, $weight);
            $shares[$i] = bcdiv($product, $total, 0);
            $remainders[$i] = bcmod($product, $total);
            $given = bcadd($given, $shares[$i]);
        }

        $left = (int) bcsub($amount, $given);
        $order = array_keys($weights);
        usort($order, fn (int $a, int $b) => bccomp($remainders[$b], $remainders[$a]) ?: $a <=> $b);
        foreach (array_slice($order, 0, $left) as $i) {
            $shares[$i] = bcadd($shares[$i], '1');
        }

        return $shares;
    }

    /** Rupees (any precision) → whole paisa, rounding half up. */
    public static function paisa(string|int|null $amount): string
    {
        return bcmul(Decimal::round($amount ?? '0', 2), '100', 0);
    }

    private static function rupees(string $paisa): string
    {
        return bcdiv($paisa, '100', 2);
    }

    /** A percentage with up to two decimals as a whole number of hundredths: 17.5 → 1750. */
    private static function basisPoints(string|int|null $percent): string
    {
        return bcmul(Decimal::round($percent ?? '0', 2), '100', 0);
    }

    /** $a ÷ $b rounded half up, for non-negative whole numbers. */
    private static function roundDiv(string $a, string $b): string
    {
        $quotient = bcdiv($a, $b, 0);

        return bccomp(bcmul(bcmod($a, $b), '2'), $b) >= 0 ? bcadd($quotient, '1') : $quotient;
    }
}
