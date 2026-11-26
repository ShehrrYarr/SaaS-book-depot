<?php

namespace App\Livewire\Shop;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** The shop's home screen. Sales and cash figures arrive with the POS (Phase 5 dashboard). */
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
        ]);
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
