<?php

namespace App\Services\Reports;

use App\Models\Customer;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Support\Decimal;
use App\Support\Reports\Period;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Sales over a period, from the invoices themselves: voided sales and
 * returns never count, returns count on the day they were taken back.
 * Amounts are what customers were charged (GST included).
 */
final class SalesReport
{
    /**
     * @return array{invoices: int, sales: string, discounts: string, returns_count: int, returns: string, net: string, tax: string, credit: string, average: string}
     */
    public function totals(Period $period, ?int $userId = null): array
    {
        $sales = $this->sales($period, $userId)
            ->selectRaw('COUNT(*) AS invoices, COALESCE(SUM(sales.total), 0) AS total, COALESCE(SUM(sales.tax), 0) AS tax')
            ->selectRaw('COALESCE(SUM(sales.discount), 0) AS bill_discount, COALESCE(SUM(sales.credit), 0) AS credit')
            ->toBase()->first();

        $lineDiscounts = (string) $this->sales($period, $userId)
            ->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')
            ->sum('sale_items.discount');

        $returns = $this->returns($period, $userId)
            ->selectRaw('COUNT(*) AS count, COALESCE(SUM(sale_returns.total), 0) AS total, COALESCE(SUM(sale_returns.tax), 0) AS tax')
            ->toBase()->first();

        $invoices = (int) $sales->invoices;

        return [
            'invoices' => $invoices,
            'sales' => Decimal::round($sales->total),
            'discounts' => Decimal::round(Decimal::add($sales->bill_discount, $lineDiscounts)),
            'returns_count' => (int) $returns->count,
            'returns' => Decimal::round($returns->total),
            'net' => Decimal::round(Decimal::sub($sales->total, $returns->total)),
            'tax' => Decimal::round(Decimal::sub($sales->tax, $returns->tax)),
            'credit' => Decimal::round($sales->credit),
            'average' => $invoices > 0 ? Decimal::round(Decimal::div($sales->total, $invoices)) : '0.00',
        ];
    }

    /**
     * Sales and returns per day or month, every day/month of the period
     * listed (empty ones as zero), oldest first.
     *
     * @return array<string, array{key: string, label: string, invoices: int, sales: string, returns: string, net: string, tax: string}>
     */
    public function byDate(Period $period, ?string $grouping = null, ?int $userId = null): array
    {
        $grouping ??= $period->grouping();
        $saleKey = $grouping === 'month' ? "DATE_FORMAT(sales.sale_date, '%Y-%m')" : 'DATE(sales.sale_date)';
        $returnKey = $grouping === 'month' ? "DATE_FORMAT(sale_returns.return_date, '%Y-%m')" : 'DATE(sale_returns.return_date)';

        $sales = $this->sales($period, $userId)
            ->selectRaw("{$saleKey} AS bucket, COUNT(*) AS invoices, SUM(sales.total) AS total, SUM(sales.tax) AS tax")
            ->groupByRaw($saleKey)->toBase()->get()->keyBy('bucket');

        $returns = $this->returns($period, $userId)
            ->selectRaw("{$returnKey} AS bucket, SUM(sale_returns.total) AS total, SUM(sale_returns.tax) AS tax")
            ->groupByRaw($returnKey)->toBase()->get()->keyBy('bucket');

        $rows = [];
        foreach ($period->buckets($grouping) as $key => $label) {
            $sale = $sales->get($key);
            $return = $returns->get($key);

            $rows[$key] = [
                'key' => $key,
                'label' => $label,
                'invoices' => (int) ($sale->invoices ?? 0),
                'sales' => Decimal::round($sale->total ?? '0'),
                'returns' => Decimal::round($return->total ?? '0'),
                'net' => Decimal::round(Decimal::sub($sale->total ?? '0', $return->total ?? '0')),
                'tax' => Decimal::round(Decimal::sub($sale->tax ?? '0', $return->tax ?? '0')),
            ];
        }

        return $rows;
    }

    /**
     * Sales and returns per customer or school (the Walk-in Customer is
     * one row), biggest net sales first.
     *
     * @return Collection<int, array{customer: Customer, invoices: int, sales: string, returns: string, net: string, credit: string}>
     */
    public function byCustomer(Period $period, string $search = '', string $type = ''): Collection
    {
        $sales = $this->sales($period)
            ->selectRaw('sales.customer_id, COUNT(*) AS invoices, SUM(sales.total) AS total, SUM(sales.credit) AS credit')
            ->groupBy('sales.customer_id')->toBase()->get()->keyBy('customer_id');

        $returns = $this->returns($period)
            ->selectRaw('sale_returns.customer_id, SUM(sale_returns.total) AS total')
            ->groupBy('sale_returns.customer_id')->toBase()->get()->keyBy('customer_id');

        $ids = $sales->keys()->merge($returns->keys())->unique()->all();

        $customers = Customer::query()->whereIn('id', $ids)
            ->when($type === 'school', fn ($q) => $q->schools())
            ->when($type === 'customer', fn ($q) => $q->where('type', '!=', 'school'))
            ->when(trim($search) !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.addcslashes(trim($search), '%_\\').'%')
                ->orWhere('phone', 'like', '%'.addcslashes(trim($search), '%_\\').'%')))
            ->get();

        return $customers->map(function (Customer $customer) use ($sales, $returns) {
            $sale = $sales->get($customer->id);
            $return = $returns->get($customer->id);

            return [
                'customer' => $customer,
                'invoices' => (int) ($sale->invoices ?? 0),
                'sales' => Decimal::round($sale->total ?? '0'),
                'returns' => Decimal::round($return->total ?? '0'),
                'net' => Decimal::round(Decimal::sub($sale->total ?? '0', $return->total ?? '0')),
                'credit' => Decimal::round($sale->credit ?? '0'),
            ];
        })->sortByDesc(fn (array $row) => (float) $row['net'])->values();
    }

    /** Sales that count: not voided, dated in the period (and made by the user, if given). */
    public function sales(Period $period, ?int $userId = null): Builder
    {
        return Sale::query()->notVoided()
            ->whereBetween('sales.sale_date', [$period->fromDate(), $period->toDate()])
            ->when($userId, fn (Builder $q) => $q->where('sales.user_id', $userId));
    }

    /** Customer returns that count: not voided, dated in the period. */
    public function returns(Period $period, ?int $userId = null): Builder
    {
        return SaleReturn::query()->notVoided()
            ->whereBetween('sale_returns.return_date', [$period->fromDate(), $period->toDate()])
            ->when($userId, fn (Builder $q) => $q->where('sale_returns.user_id', $userId));
    }
}
