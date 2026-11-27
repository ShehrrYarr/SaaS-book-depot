<?php

namespace App\Services\Reports;

use App\Models\Sale;
use App\Models\SaleReturn;
use App\Support\Decimal;
use App\Support\Reports\Period;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * What sold, by item or by category, and what it earned: revenue without
 * GST after every discount, less customer returns (on the day they came
 * back), and the cost of those goods at their weighted-average cost when
 * sold. Profit = revenue − cost.
 */
final class ItemSalesReport
{
    public const SORTS = [
        'revenue' => 'revenue',
        'profit' => 'profit',
        'sold' => 'sold',
        'margin' => 'margin',
        'name' => 'name',
    ];

    /**
     * Grouped rows, ready to paginate: id, name, (unit, category, parent for
     * items; items for categories), sold, returned, revenue, cost, profit.
     */
    public function query(Period $period, string $by = 'item', string $search = '', ?int $categoryId = null, string $sort = 'revenue', string $direction = 'desc'): Builder
    {
        $query = $this->filtered($period, $search, $categoryId)
            ->selectRaw('SUM(lines.sold) AS sold, SUM(lines.returned) AS returned')
            ->selectRaw('SUM(lines.revenue) AS revenue, SUM(lines.cost) AS cost, SUM(lines.revenue) - SUM(lines.cost) AS profit')
            ->selectRaw('CASE WHEN SUM(lines.revenue) = 0 THEN NULL ELSE (SUM(lines.revenue) - SUM(lines.cost)) / SUM(lines.revenue) * 100 END AS margin');

        if ($by === 'category') {
            $query->addSelect('c.id', 'c.name', 'pc.name AS parent')
                ->selectRaw('COUNT(DISTINCT p.id) AS items')
                ->groupBy('c.id', 'c.name', 'pc.name');
        } else {
            $query->addSelect('p.id', 'p.name', 'u.short_name AS unit', 'c.name AS category', 'pc.name AS parent')
                ->groupBy('p.id', 'p.name', 'u.short_name', 'c.name', 'pc.name');
        }

        $column = self::SORTS[$sort] ?? 'revenue';
        $direction = $direction === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($column === 'name' ? ($by === 'category' ? 'c.name' : 'p.name') : $column, $direction)
            ->orderBy($by === 'category' ? 'c.name' : 'p.name');
    }

    /** @return array{sold: string, returned: string, revenue: string, cost: string, profit: string, margin: ?string} */
    public function totals(Period $period, string $search = '', ?int $categoryId = null): array
    {
        $row = $this->filtered($period, $search, $categoryId)
            ->selectRaw('COALESCE(SUM(lines.sold), 0) AS sold, COALESCE(SUM(lines.returned), 0) AS returned')
            ->selectRaw('COALESCE(SUM(lines.revenue), 0) AS revenue, COALESCE(SUM(lines.cost), 0) AS cost')
            ->first();

        return self::finish($row->sold, $row->returned, $row->revenue, $row->cost);
    }

    /**
     * Rows with their figures rounded and the margin worked out.
     *
     * @return array{sold: string, returned: string, revenue: string, cost: string, profit: string, margin: ?string}
     */
    public static function finish(string|int|float|null $sold, string|int|float|null $returned, string|int|float|null $revenue, string|int|float|null $cost): array
    {
        $revenue = Decimal::round($revenue ?? '0');
        $cost = Decimal::round($cost ?? '0');
        $profit = Decimal::sub($revenue, $cost);

        return [
            'sold' => Decimal::of($sold ?? '0'),
            'returned' => Decimal::of($returned ?? '0'),
            'revenue' => $revenue,
            'cost' => $cost,
            'profit' => Decimal::round($profit),
            'margin' => Decimal::isZero($revenue) ? null : Decimal::round(Decimal::mul(Decimal::div($profit, $revenue), 100), 1),
        ];
    }

    /** Every sold and returned line of the period, with names joined in and the page's filters applied. */
    private function filtered(Period $period, string $search, ?int $categoryId): Builder
    {
        $query = DB::query()->fromSub($this->lines($period), 'lines')
            ->join('product_variants as v', 'v.id', '=', 'lines.variant_id')
            ->join('products as p', 'p.id', '=', 'v.product_id')
            ->join('categories as c', 'c.id', '=', 'p.category_id')
            ->leftJoin('categories as pc', 'pc.id', '=', 'c.parent_id')
            ->leftJoin('units as u', 'u.id', '=', 'p.base_unit_id');

        foreach (preg_split('/\s+/u', trim($search), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $query->where(fn (Builder $q) => $q->where('p.name', 'like', $like)->orWhere('v.sku', 'like', $like)
                ->orWhere('c.name', 'like', $like)->orWhere('pc.name', 'like', $like));
        }

        if ($categoryId) {
            $query->where(fn (Builder $q) => $q->where('c.id', $categoryId)->orWhere('c.parent_id', $categoryId));
        }

        return $query;
    }

    /**
     * One row per sold line (positive) and per returned line (negative),
     * in base units: variant_id, sold, returned, revenue, cost.
     */
    public function lines(Period $period): Builder
    {
        $sales = Sale::query()->notVoided()
            ->whereBetween('sales.sale_date', [$period->fromDate(), $period->toDate()])
            ->join('sale_items as li', 'li.sale_id', '=', 'sales.id')
            ->selectRaw('li.variant_id, li.base_quantity AS sold, 0 AS returned, li.net_amount AS revenue, li.base_quantity * li.unit_cost AS cost')
            ->toBase();

        $returns = SaleReturn::query()->notVoided()
            ->whereBetween('sale_returns.return_date', [$period->fromDate(), $period->toDate()])
            ->join('sale_return_items as li', 'li.sale_return_id', '=', 'sale_returns.id')
            ->selectRaw('li.variant_id, 0 AS sold, li.base_quantity AS returned, -li.net_amount AS revenue, -(li.base_quantity * li.unit_cost) AS cost')
            ->toBase();

        return $sales->unionAll($returns);
    }
}
