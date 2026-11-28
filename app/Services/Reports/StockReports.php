<?php

namespace App\Services\Reports;

use App\Enums\StockMovementType;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Support\Reports\Period;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Stock reports, all in base units: what the stock is worth now (at
 * weighted-average cost and at retail price), how each item's stock moved
 * over a period, and what needs reordering.
 */
final class StockReports
{
    /** Stock on hand of the row's variant across all locations. */
    public const ON_HAND = '(SELECT COALESCE(SUM(sl.quantity), 0) FROM stock_levels sl WHERE sl.variant_id = product_variants.id)';

    /** Movement types that bring stock in, take it out, or correct it, with their column names. */
    public const MOVEMENT_COLUMNS = [
        'purchased' => StockMovementType::Purchase,
        'customer_returns' => StockMovementType::SaleReturn,
        'sold' => StockMovementType::Sale,
        'supplier_returns' => StockMovementType::PurchaseReturn,
        'written_off' => StockMovementType::WriteOff,
        'adjusted' => StockMovementType::Adjustment,
        'opening_entered' => StockMovementType::Opening,
    ];

    /**
     * Stock-tracked variants with stock on hand (archived items too: their
     * stock is still on the shelf), valued at average cost and at the base
     * unit's retail price. Stock below zero is listed but valued at nothing.
     */
    public function valuation(string $search = '', ?int $categoryId = null): Builder
    {
        $onHand = self::ON_HAND;

        $query = $this->variants($search, $categoryId)
            ->leftJoin('product_units as pu', fn ($join) => $join->on('pu.variant_id', '=', 'product_variants.id')->where('pu.is_base', true))
            ->select('product_variants.*')
            ->selectRaw("{$onHand} AS on_hand")
            ->selectRaw('COALESCE(pu.retail_price, 0) AS retail_price')
            ->selectRaw("GREATEST({$onHand}, 0) * product_variants.avg_cost AS cost_value")
            ->selectRaw("GREATEST({$onHand}, 0) * COALESCE(pu.retail_price, 0) AS retail_value")
            ->whereRaw("{$onHand} <> 0");

        return $query;
    }

    /**
     * Valuation totals, and per category (top-level categories with their
     * subcategories rolled up).
     *
     * @return array{totals: object, categories: \Illuminate\Support\Collection<int, object>}
     */
    public function valuationSummary(string $search = '', ?int $categoryId = null): array
    {
        $rows = DB::query()->fromSub(
            $this->valuation($search, $categoryId)->toBase()
                ->addSelect(DB::raw('COALESCE(c.parent_id, c.id) AS top_category_id')),
            'stock'
        );

        $totals = (clone $rows)
            ->selectRaw('COUNT(*) AS items, COALESCE(SUM(on_hand > 0), 0) AS in_stock, COALESCE(SUM(on_hand < 0), 0) AS below_zero')
            ->selectRaw('COALESCE(SUM(GREATEST(on_hand, 0)), 0) AS units')
            ->selectRaw('COALESCE(SUM(cost_value), 0) AS cost_value, COALESCE(SUM(retail_value), 0) AS retail_value')
            ->first();

        $categories = (clone $rows)
            ->join('categories as tc', 'tc.id', '=', 'stock.top_category_id')
            ->selectRaw('tc.id, tc.name, COUNT(*) AS items, SUM(GREATEST(on_hand, 0)) AS units')
            ->selectRaw('SUM(cost_value) AS cost_value, SUM(retail_value) AS retail_value')
            ->groupBy('tc.id', 'tc.name')
            ->orderByDesc('cost_value')
            ->get();

        return ['totals' => $totals, 'categories' => $categories];
    }

    /**
     * Per variant: stock before the period, each kind of movement during
     * it (signed, base units) and stock at its end. Items with no stock and
     * no movement in the period are left out unless $all.
     */
    public function movement(Period $period, string $search = '', ?int $categoryId = null, bool $all = false): Builder
    {
        $start = $period->startsAt()->toDateTimeString();
        $end = $period->endsAt()->toDateTimeString();

        // Stock before the period: one sum per item over all earlier history,
        // read from the report index alone (MySQL doesn't pick it unprompted).
        $before = StockMovement::query()
            ->forceIndex('stock_movements_report_index')
            ->where('created_at', '<', $start)
            ->groupBy('variant_id')
            ->select('variant_id')
            ->selectRaw('SUM(quantity) AS opening');

        // The period's own movements, by kind. A short period reads just its
        // rows; over a couple of months, scanning the report index is quicker.
        $during = StockMovement::query()
            ->when($period->days() > Period::MAX_DAILY_DAYS, fn ($q) => $q->forceIndex('stock_movements_report_index'))
            ->whereBetween('created_at', [$start, $end])
            ->groupBy('variant_id')
            ->select('variant_id')
            ->selectRaw('SUM(quantity) AS net')
            ->selectRaw('COUNT(*) AS moves');
        foreach (self::MOVEMENT_COLUMNS as $column => $type) {
            $during->selectRaw("SUM(CASE WHEN type = ? THEN quantity ELSE 0 END) AS {$column}", [$type->value]);
        }

        $query = $this->variants($search, $categoryId)
            ->leftJoinSub($before->toBase(), 'o', 'o.variant_id', '=', 'product_variants.id')
            ->leftJoinSub($during->toBase(), 'm', 'm.variant_id', '=', 'product_variants.id')
            ->select('product_variants.*')
            ->selectRaw('COALESCE(o.opening, 0) AS opening')
            ->selectRaw('COALESCE(o.opening, 0) + COALESCE(m.net, 0) AS closing')
            ->selectRaw('COALESCE(m.moves, 0) AS moves');
        foreach (array_keys(self::MOVEMENT_COLUMNS) as $column) {
            $query->selectRaw("COALESCE(m.{$column}, 0) AS {$column}");
        }

        // Items that never moved by the period's end aren't listed at all;
        // without $all, nor are those with no stock and no movement in it.
        $all
            ? $query->where(fn ($q) => $q->whereNotNull('o.variant_id')->orWhereNotNull('m.variant_id'))
            : $query->where(fn ($q) => $q->where('m.moves', '>', 0)->orWhereRaw('COALESCE(o.opening, 0) + COALESCE(m.net, 0) <> 0'));

        return $query;
    }

    /** @return object totals of every movement column over the same rows */
    public function movementTotals(Period $period, string $search = '', ?int $categoryId = null, bool $all = false): object
    {
        $columns = array_merge(['opening', 'closing'], array_keys(self::MOVEMENT_COLUMNS));

        $query = DB::query()->fromSub($this->movement($period, $search, $categoryId, $all)->toBase(), 'rows');
        foreach ($columns as $column) {
            $query->selectRaw("COALESCE(SUM({$column}), 0) AS {$column}");
        }

        return $query->selectRaw('COUNT(*) AS items')->first();
    }

    /**
     * Active stock-tracked variants at or below their alert level, or out
     * of stock, with what sold in the last 30 days and where they were last
     * bought.
     */
    public function reorder(string $search = '', ?int $categoryId = null, string $show = 'reorder'): Builder
    {
        $default = CurrentShop::getOrFail()->lowStockThreshold();
        $onHand = self::ON_HAND;
        $alert = 'COALESCE(product_variants.low_stock_threshold, ?)';
        $since = now()->subDays(30)->startOfDay()->toDateTimeString();

        $sold = '(SELECT COALESCE(-SUM(sm.quantity), 0) FROM stock_movements sm WHERE sm.variant_id = product_variants.id'
            ." AND sm.type IN ('sale', 'sale_return') AND sm.created_at >= ?)";

        $lastBill = '(SELECT pbi.id FROM purchase_bill_items pbi JOIN purchase_bills pb ON pb.id = pbi.purchase_bill_id'
            .' WHERE pbi.variant_id = product_variants.id AND pb.voided_at IS NULL ORDER BY pb.bill_date DESC, pb.id DESC LIMIT 1)';

        $query = $this->variants($search, $categoryId, activeOnly: true)
            ->select('product_variants.*')
            ->selectRaw("{$onHand} AS on_hand")
            ->selectRaw("{$alert} AS alert_level", [$default])
            ->selectRaw("{$sold} AS sold_30", [$since])
            ->selectRaw("{$lastBill} AS last_bill_item_id");

        match ($show) {
            'out' => $query->whereRaw("{$onHand} <= 0"),
            'low' => $query->whereRaw("{$onHand} > 0 AND {$alert} > 0 AND {$onHand} <= {$alert}", [$default, $default]),
            default => $query->whereRaw("({$onHand} <= 0 OR ({$alert} > 0 AND {$onHand} <= {$alert}))", [$default, $default]),
        };

        return $query;
    }

    /** Stock-tracked variants with their product and category joined, filtered by the page's search and category. */
    private function variants(string $search, ?int $categoryId, bool $activeOnly = false): Builder
    {
        $query = ProductVariant::query()
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->join('categories as c', 'c.id', '=', 'products.category_id')
            ->where('products.track_stock', true)
            ->when($activeOnly, fn (Builder $q) => $q->where('products.is_active', true)->where('product_variants.is_active', true))
            ->with(['product.category.parent', 'product.baseUnit']);

        foreach (preg_split('/\s+/u', trim($search), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $query->where(fn (Builder $q) => $q->where('products.name', 'like', $like)
                ->orWhere('product_variants.sku', 'like', $like)
                ->orWhere('product_variants.option1', 'like', $like)
                ->orWhere('product_variants.option2', 'like', $like)
                ->orWhere('product_variants.option3', 'like', $like)
                ->orWhereExists(fn ($sub) => $sub->select(DB::raw(1))->from('product_units')
                    ->whereColumn('product_units.variant_id', 'product_variants.id')->where('product_units.barcode', $word)));
        }

        if ($categoryId) {
            $query->where(fn (Builder $q) => $q->where('c.id', $categoryId)->orWhere('c.parent_id', $categoryId));
        }

        return $query;
    }
}
