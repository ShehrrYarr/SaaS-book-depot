<?php

namespace App\Services\Reports;

use App\Enums\StockMovementType;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\StockMovement;
use App\Support\Decimal;
use App\Support\Reports\Period;
use Illuminate\Support\Facades\DB;

/**
 * The period's profit: revenue without GST (sales less customer returns),
 * less the cost of those goods, less expenses, less settlement discounts
 * given (plus those received from suppliers), plus or minus the value of
 * stock adjustments and write-offs. GST is shown apart: it isn't income.
 */
final class ProfitAndLoss
{
    public function __construct(
        private readonly ItemSalesReport $items,
        private readonly SalesReport $sales,
    ) {}

    /**
     * @return array{
     *     sales: string, returns: string, revenue: string, sales_cost: string, returns_cost: string, cost: string,
     *     gross: string, gross_margin: ?string,
     *     expenses: list<array{name: string, amount: string}>, expenses_total: string,
     *     discounts_given: string, discounts_received: string,
     *     adjustments: string, write_offs: string,
     *     net: string, net_margin: ?string, tax: string,
     * }
     */
    public function statement(Period $period): array
    {
        $lines = DB::query()->fromSub($this->items->lines($period), 'lines')
            // A sold line has returned = 0; a returned line returned > 0 and negative revenue and cost.
            ->selectRaw('COALESCE(SUM(CASE WHEN lines.returned = 0 THEN lines.revenue ELSE 0 END), 0) AS sales')
            ->selectRaw('COALESCE(SUM(CASE WHEN lines.returned > 0 THEN -lines.revenue ELSE 0 END), 0) AS returns')
            ->selectRaw('COALESCE(SUM(CASE WHEN lines.returned = 0 THEN lines.cost ELSE 0 END), 0) AS sales_cost')
            ->selectRaw('COALESCE(SUM(CASE WHEN lines.returned > 0 THEN -lines.cost ELSE 0 END), 0) AS returns_cost')
            ->first();

        $sales = Decimal::round($lines->sales);
        $returns = Decimal::round($lines->returns);
        $revenue = Decimal::sub($sales, $returns);
        $salesCost = Decimal::round($lines->sales_cost);
        $returnsCost = Decimal::round($lines->returns_cost);
        // Rounded once, from the exact costs, so it matches the item report's total.
        $cost = Decimal::round(Decimal::sub($lines->sales_cost, $lines->returns_cost));
        $gross = Decimal::sub($revenue, $cost);

        $expenses = Expense::query()->notVoided()
            ->whereBetween('expenses.expense_date', [$period->fromDate(), $period->toDate()])
            ->join('expense_categories as ec', 'ec.id', '=', 'expenses.expense_category_id')
            ->selectRaw('ec.name, SUM(expenses.amount) AS amount')
            ->groupBy('ec.id', 'ec.name')->orderByDesc('amount')
            ->toBase()->get()
            ->map(fn ($row) => ['name' => $row->name, 'amount' => Decimal::round($row->amount)])->all();
        $expensesTotal = Decimal::sum(array_column($expenses, 'amount'));

        $discounts = Payment::query()->notVoided()
            ->whereBetween('payment_date', [$period->fromDate(), $period->toDate()])
            ->selectRaw("COALESCE(SUM(CASE WHEN party_type = 'customer' AND direction = 'in' THEN discount ELSE 0 END), 0) AS given")
            ->selectRaw("COALESCE(SUM(CASE WHEN party_type = 'supplier' AND direction = 'out' THEN discount ELSE 0 END), 0) AS received")
            ->toBase()->first();

        $stock = StockMovement::query()
            ->whereIn('type', [StockMovementType::Adjustment->value, StockMovementType::WriteOff->value])
            ->whereBetween('created_at', [$period->startsAt(), $period->endsAt()])
            ->selectRaw('type, SUM(quantity * unit_cost) AS value')->groupBy('type')
            ->toBase()->pluck('value', 'type');

        $adjustments = Decimal::round($stock[StockMovementType::Adjustment->value] ?? '0');
        $writeOffs = Decimal::round($stock[StockMovementType::WriteOff->value] ?? '0'); // negative: stock lost

        $net = Decimal::sub($gross, $expensesTotal);
        $net = Decimal::sub($net, $discounts->given);
        $net = Decimal::add($net, $discounts->received);
        $net = Decimal::add(Decimal::add($net, $adjustments), $writeOffs);

        $totals = $this->sales->totals($period);
        $margin = fn (string $value) => Decimal::isZero($revenue) ? null : Decimal::round(Decimal::mul(Decimal::div($value, $revenue), 100), 1);

        return [
            'sales' => $sales,
            'returns' => $returns,
            'revenue' => Decimal::round($revenue),
            'sales_cost' => $salesCost,
            'returns_cost' => $returnsCost,
            'cost' => Decimal::round($cost),
            'gross' => Decimal::round($gross),
            'gross_margin' => $margin($gross),
            'expenses' => $expenses,
            'expenses_total' => Decimal::round($expensesTotal),
            'discounts_given' => Decimal::round($discounts->given),
            'discounts_received' => Decimal::round($discounts->received),
            'adjustments' => $adjustments,
            'write_offs' => $writeOffs,
            'net' => Decimal::round($net),
            'net_margin' => $margin($net),
            'tax' => $totals['tax'],
        ];
    }
}
