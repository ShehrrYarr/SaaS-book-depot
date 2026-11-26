<?php

namespace App\Livewire\Shop;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Supplier;
use App\Models\User;
use App\Support\Decimal;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** The shop's home screen. Sales figures and charts arrive with the POS and the Phase 5 dashboard. */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Dashboard')]
class Dashboard extends Component
{
    public function render(): View
    {
        $shop = CurrentShop::getOrFail();
        $user = Auth::guard('web')->user();

        return view('livewire.shop.dashboard', [
            'shop' => $shop,
            'user' => $user,
            'staffCount' => $shop->users()->where('is_active', true)->count(),
            'roleCount' => $shop->roles()->count(),
            'role' => $user->primaryRole(),
            'stock' => $user->can('products.view') ? $this->stockFigures($shop->lowStockThreshold()) : null,
            'money' => $this->moneyFigures($user),
        ]);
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

    /** @return array{products: int, low: int, out: int} catalog size and stock alerts */
    private function stockFigures(int $default): array
    {
        $onHand = '(SELECT COALESCE(SUM(sl.quantity), 0) FROM stock_levels sl WHERE sl.variant_id = product_variants.id)';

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
        ];
    }
}
