<?php

namespace App\Services\Orders;

use App\Models\ProductUnit;
use App\Services\Sales\SaleMath;
use App\Support\Decimal;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Lines and totals for quotations and sales orders: each line at an agreed
 * price per unit with a discount %, and GST from the document's rate or the
 * item's own (worked out by SaleMath, like a sale).
 */
final class DocumentLines
{
    /**
     * @param  list<array{product_unit_id: int, quantity: string, unit_price: string, discount_percent?: ?string}>  $lines
     * @return array{rows: list<array>, subtotal: string, discount: string, tax: string, total: string, inclusive: bool}
     */
    public static function build(array $lines, ?string $taxRate): array
    {
        if ($lines === []) {
            throw new InvalidArgumentException('Add at least one item.');
        }

        /** @var Collection<int, ProductUnit> $units */
        $units = ProductUnit::query()->with(['unit', 'variant.product'])->whereKey(collect($lines)->pluck('product_unit_id'))->get()->keyBy('id');
        $inclusive = (bool) CurrentShop::getOrFail()->setting('sales.tax_inclusive', false);

        $prepared = [];
        foreach ($lines as $line) {
            $unit = $units[$line['product_unit_id']] ?? throw new InvalidArgumentException('An item no longer exists.');
            if (! is_numeric($line['quantity']) || ! Decimal::isPositive($line['quantity']) || ! is_numeric($line['unit_price']) || Decimal::isNegative($line['unit_price'])) {
                throw new InvalidArgumentException("Check the quantity and price of {$unit->variant->displayName()}.");
            }
            $percent = filled($line['discount_percent'] ?? null) ? Decimal::round($line['discount_percent'], 2) : '0.00';
            if (Decimal::isNegative($percent) || Decimal::cmp($percent, 100) > 0) {
                throw new InvalidArgumentException('A discount is between 0 and 100%.');
            }
            $gross = Decimal::round(Decimal::mul($line['quantity'], $line['unit_price']), 2);

            $prepared[] = [
                'unit' => $unit,
                'quantity' => Decimal::trim(Decimal::round($line['quantity'], 3)),
                'unit_price' => Decimal::round($line['unit_price'], 2),
                'discount_percent' => $percent,
                'discount' => SaleMath::discountFrom(Decimal::trim($percent).'%', $gross),
                'tax_rate' => $taxRate !== null && $taxRate !== '' ? Decimal::round($taxRate, 2) : ($unit->variant->product->tax_rate !== null ? (string) $unit->variant->product->tax_rate : '0'),
            ];
        }

        $math = SaleMath::totals(array_map(fn ($row) => [
            'quantity' => $row['quantity'], 'unit_price' => $row['unit_price'], 'discount' => $row['discount'], 'tax_rate' => $row['tax_rate'],
        ], $prepared), '0', $inclusive);

        $rows = [];
        foreach ($prepared as $i => $row) {
            $unit = $row['unit'];
            $rows[] = [
                'variant_id' => $unit->variant_id,
                'product_unit_id' => $unit->id,
                'item_name' => $unit->variant->displayName(),
                'unit_label' => $unit->unit->name,
                'factor' => $unit->factor,
                'quantity' => $row['quantity'],
                'unit_price' => $row['unit_price'],
                'discount_percent' => $row['discount_percent'],
                'discount' => $math['lines'][$i]['discount'],
                'tax_rate' => $math['lines'][$i]['tax_rate'],
                'line_total' => $math['lines'][$i]['line_total'],
                'tax_amount' => $math['lines'][$i]['tax_amount'],
                'sort_order' => $i,
            ];
        }

        return [
            'rows' => $rows,
            'subtotal' => $math['subtotal'],
            'discount' => Decimal::round(Decimal::sum(array_column($rows, 'discount')), 2),
            'tax' => $math['tax'],
            'total' => $math['total'],
            'inclusive' => $inclusive,
        ];
    }
}
