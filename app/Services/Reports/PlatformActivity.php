<?php

namespace App\Services\Reports;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\Shop;
use App\Support\Tenancy\CurrentShop;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Super Admin figures across every shop: how much the platform is used
 * (invoices made, shops selling, when each shop last sold). Shops' sales
 * values stay with the shops: the portal counts invoices, not rupees.
 * Voided sales never count.
 */
final class PlatformActivity
{
    /** @return array{invoices_month: int, invoices_today: int, selling_month: int, active_week: int} */
    public function totals(): array
    {
        return CurrentShop::bypass(function () {
            $month = Sale::query()->notVoided()->where('sale_date', '>=', today()->startOfMonth()->toDateString());

            return [
                'invoices_month' => (clone $month)->count(),
                'invoices_today' => Sale::query()->notVoided()->whereDate('sale_date', today())->count(),
                'selling_month' => (clone $month)->distinct()->count('shop_id'),
                'active_week' => Sale::query()->notVoided()->where('sale_date', '>=', today()->subDays(6)->toDateString())->distinct()->count('shop_id'),
            ];
        });
    }

    /**
     * Invoices and selling shops per month, oldest first.
     *
     * @return array{labels: list<string>, invoices: list<int>, shops: list<int>}
     */
    public function monthly(int $months = 12): array
    {
        $start = CarbonImmutable::today()->startOfMonth()->subMonthsNoOverflow($months - 1);

        $rows = CurrentShop::bypass(fn () => Sale::query()->notVoided()
            ->where('sale_date', '>=', $start->toDateString())
            ->selectRaw("DATE_FORMAT(sale_date, '%Y-%m') AS month, COUNT(*) AS invoices, COUNT(DISTINCT shop_id) AS shops")
            ->groupBy('month')
            ->toBase()->get()->keyBy('month'));

        $labels = $invoices = $shops = [];
        for ($i = 0; $i < $months; $i++) {
            $month = $start->addMonthsNoOverflow($i);
            $row = $rows->get($month->format('Y-m'));
            $labels[] = $month->format('M y');
            $invoices[] = (int) ($row->invoices ?? 0);
            $shops[] = (int) ($row->shops ?? 0);
        }

        return ['labels' => $labels, 'invoices' => $invoices, 'shops' => $shops];
    }

    /** @return Collection<int, array{shop: Shop, invoices: int, last_sale: ?CarbonImmutable}> the shops with the most invoices this month */
    public function busiestShops(int $limit = 6): Collection
    {
        $rows = CurrentShop::bypass(fn () => Sale::query()->notVoided()
            ->where('sale_date', '>=', today()->startOfMonth()->toDateString())
            ->selectRaw('shop_id, COUNT(*) AS invoices, MAX(created_at) AS last_sale')
            ->groupBy('shop_id')->orderByDesc('invoices')->limit($limit)
            ->toBase()->get());

        $shops = Shop::query()->whereIn('id', $rows->pluck('shop_id'))->get()->keyBy('id');

        return $rows->filter(fn ($row) => $shops->has($row->shop_id))->map(fn ($row) => [
            'shop' => $shops[$row->shop_id],
            'invoices' => (int) $row->invoices,
            'last_sale' => $row->last_sale ? CarbonImmutable::parse($row->last_sale) : null,
        ])->values();
    }

    /** @return array{invoices_month: int, invoices_total: int, last_sale: ?CarbonImmutable, products: int, customers: int, open_shifts: int} one shop's usage */
    public function forShop(Shop $shop): array
    {
        return CurrentShop::runAs($shop, function () {
            $sales = Sale::query()->notVoided();
            $last = (clone $sales)->max('created_at');

            return [
                'invoices_month' => (clone $sales)->where('sale_date', '>=', today()->startOfMonth()->toDateString())->count(),
                'invoices_total' => (clone $sales)->count(),
                'last_sale' => $last ? CarbonImmutable::parse($last) : null,
                'products' => Product::query()->where('is_active', true)->count(),
                'customers' => Customer::query()->listed()->count(),
                'open_shifts' => Shift::query()->whereNull('closed_at')->count(),
            ];
        });
    }
}
