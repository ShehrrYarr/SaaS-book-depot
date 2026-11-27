<?php

namespace App\Livewire\Shop;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SalesOrder;
use App\Models\Shift;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Reports\ItemSalesReport;
use App\Services\Reports\PaymentsReport;
use App\Services\Reports\SalesReport;
use App\Services\Reports\StockReports;
use App\Support\Decimal;
use App\Support\Reports\Period;
use App\Support\Tenancy\CurrentShop;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The shop's home screen: today's and this month's selling, profit, money
 * and stock at a glance, with charts. Each figure appears only to staff
 * whose role may see it: shop-wide sales need "See every cashier's sales"
 * or the sales reports; profit needs the financial reports.
 */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Dashboard')]
class Dashboard extends Component
{
    public function render(SalesReport $sales, ItemSalesReport $items, PaymentsReport $payments): View
    {
        $shop = CurrentShop::getOrFail();
        $user = Auth::guard('web')->user();
        $shopWide = $user->canAny(['sales.view-all', 'reports.view']);

        return view('livewire.shop.dashboard', [
            'shop' => $shop,
            'user' => $user,
            'staffCount' => $shop->users()->where('is_active', true)->count(),
            'roleCount' => $shop->roles()->count(),
            'role' => $user->primaryRole(),
            'stock' => $user->can('products.view') ? $this->stockFigures($shop->lowStockThreshold(), $user) : null,
            'money' => $this->moneyFigures($user),
            'selling' => $this->sellingFigures($user, $sales, $shopWide),
            'month' => $shopWide ? $this->monthFigures($user, $sales, $items, $payments) : null,
            'debtors' => $user->can('customers.view')
                ? Customer::query()->listed()->where('balance', '>', 0)->orderByDesc('balance')->limit(5)->get()
                : null,
            'recent' => $user->canAny(['pos.access', 'sales.view-all'])
                ? Sale::query()->with('customer')->when(! $user->can('sales.view-all'), fn ($q) => $q->where('user_id', $user->id))
                    ->latest('id')->limit(6)->get()
                : null,
        ]);
    }

    /** @return array{today: string, count: int, returns: string, mine: bool, shift: ?Shift, orders: ?int}|null today's sales (the user's own unless they see all) */
    private function sellingFigures(User $user, SalesReport $sales, bool $shopWide): ?array
    {
        if (! $user->canAny(['pos.access', 'sales.view-all', 'reports.view'])) {
            return null;
        }

        $today = $sales->totals(Period::make('today'), $shopWide ? null : $user->id);

        return [
            'today' => $today['net'],
            'count' => $today['invoices'],
            'returns' => $today['returns'],
            'mine' => ! $shopWide,
            'shift' => $user->can('pos.access') ? Shift::openFor($user) : null,
            'orders' => $user->can('orders.manage') ? SalesOrder::query()->whereIn('status', ['open', 'partial'])->count() : null,
        ];
    }

    /**
     * This month so far against the same days of last month, the last 30
     * days by day, how this month's sales were paid and what sold best.
     */
    private function monthFigures(User $user, SalesReport $sales, ItemSalesReport $items, PaymentsReport $payments): array
    {
        $month = Period::make('this_month');
        $lastStart = $month->from->subMonthNoOverflow();
        $lastEnd = $lastStart->addDays($month->days() - 1)->min($lastStart->endOfMonth()->startOfDay());
        $now = $sales->totals($month);
        $before = $sales->totals(Period::between($lastStart, $lastEnd));

        $days = $sales->byDate(Period::make('last_30'), 'day');
        $paid = $payments->summary($month);
        $mix = collect($paid['methods'])->map(fn (array $method) => ['label' => $method['label'], 'value' => (float) $method['sales']])
            ->push(['label' => 'On account', 'value' => (float) $paid['sales']['credit']])
            ->filter(fn (array $slice) => $slice['value'] > 0)->values();

        $financial = $user->can('reports.financial');
        $profit = $financial ? $items->totals($month) : null;

        return [
            'period' => $month,
            'net' => $now['net'],
            'invoices' => $now['invoices'],
            'change' => Decimal::isPositive($before['net'])
                ? Decimal::round(Decimal::mul(Decimal::div(Decimal::sub($now['net'], $before['net']), $before['net']), 100), 1)
                : null,
            'profit' => $profit,
            'chart' => [
                'labels' => array_map(fn ($row) => CarbonImmutable::parse($row['key'])->format('j M'), array_values($days)),
                'net' => array_map(fn ($row) => (float) $row['net'], array_values($days)),
            ],
            'mix' => $mix,
            'top' => $user->can('reports.view')
                ? $items->query($month, 'item', sort: 'revenue')->limit(5)->get()
                    ->map(fn ($row) => (object) array_merge((array) $row, ItemSalesReport::finish($row->sold, $row->returned, $row->revenue, $row->cost),
                        $financial ? [] : ['cost' => null, 'profit' => null, 'margin' => null]))
                : null,
        ];
    }

    /** @return array{cash?: string, bank?: string, receivable?: string, payable?: string} only what the user may see */
    private function moneyFigures(User $user): array
    {
        $figures = [];

        if ($user->can('accounts.view')) {
            $accounts = Account::query()->active()->get(['id', 'type', 'balance']);
            $figures['cash'] = Decimal::sum($accounts->filter->isCash()->pluck('balance'));
            $figures['bank'] = Decimal::sum($accounts->reject->isCash()->pluck('balance'));
        }
        if ($user->can('customers.view')) {
            $figures['receivable'] = (string) Customer::query()->listed()->where('balance', '>', 0)->sum('balance');
        }
        if ($user->can('suppliers.manage')) {
            $figures['payable'] = (string) Supplier::query()->where('balance', '>', 0)->sum('balance');
        }

        return $figures;
    }

    /** @return array{products: int, low: int, out: int, value: ?string} catalog size, stock alerts and (financial reports) stock value at cost */
    private function stockFigures(int $default, User $user): array
    {
        $onHand = StockReports::ON_HAND;

        $alerts = DB::query()->fromSub(
            ProductVariant::query()
                ->join('products', 'products.id', '=', 'product_variants.product_id')
                ->where('products.is_active', true)->where('product_variants.is_active', true)->where('products.track_stock', true)
                ->selectRaw("{$onHand} AS on_hand, COALESCE(product_variants.low_stock_threshold, ?) AS alert_level", [$default]),
            'stock'
        )->selectRaw('COALESCE(SUM(on_hand > 0 AND alert_level > 0 AND on_hand <= alert_level), 0) AS low_count')
            ->selectRaw('COALESCE(SUM(on_hand <= 0), 0) AS out_count')
            ->first();

        return [
            'products' => Product::query()->where('is_active', true)->count(),
            'low' => (int) $alerts->low_count,
            'out' => (int) $alerts->out_count,
            'value' => $user->can('reports.financial') ? (string) app(StockReports::class)->valuationSummary()['totals']->cost_value : null,
        ];
    }
}
