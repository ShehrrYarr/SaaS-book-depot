<?php

namespace App\Livewire\Shop\Inventory;

use App\Livewire\Concerns\WithTable;
use App\Models\Category;
use App\Models\ProductVariant;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Stock on hand per item, with low-stock and out-of-stock filters
 * (permission: products.view; values at cost need products.view-cost).
 */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Stock levels')]
class Stock extends Component
{
    use WithTable;

    /** Stock on hand of the row's variant across all locations. */
    private const ON_HAND = '(SELECT COALESCE(SUM(sl.quantity), 0) FROM stock_levels sl WHERE sl.variant_id = product_variants.id)';

    #[Url(as: 'category', except: '')]
    public string $categoryFilter = '';

    /** '' all · reorder (low or out) · low · out */
    #[Url(as: 'show', except: '')]
    public string $stockFilter = '';

    protected function sortableColumns(): array
    {
        return ['name' => 'products.name', 'stock' => 'on_hand', 'value' => 'stock_value'];
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['categoryFilter', 'stockFilter'], true)) {
            $this->resetPage();
        }
    }

    private function baseQuery(int $default): Builder
    {
        return ProductVariant::query()
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->where('products.track_stock', true)
            ->where('products.is_active', true)
            ->where('product_variants.is_active', true);
    }

    public function render(): View
    {
        $shop = CurrentShop::getOrFail();
        $default = $shop->lowStockThreshold();
        $onHand = self::ON_HAND;
        $alert = 'COALESCE(product_variants.low_stock_threshold, ?)';
        $categories = Category::tree();

        $query = $this->baseQuery($default)
            ->select('product_variants.*')
            ->selectRaw("{$onHand} AS on_hand")
            ->selectRaw("{$alert} AS alert_level", [$default])
            ->selectRaw("{$onHand} * product_variants.avg_cost AS stock_value")
            ->with(['product.category.parent', 'product.baseUnit', 'units.unit']);

        foreach (preg_split('/\s+/u', trim($this->search), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $query->where(fn (Builder $q) => $q->where('products.name', 'like', $like)
                ->orWhere('product_variants.sku', 'like', $like)
                ->orWhere('product_variants.option1', 'like', $like)
                ->orWhere('product_variants.option2', 'like', $like)
                ->orWhere('product_variants.option3', 'like', $like)
                ->orWhereExists(fn ($sub) => $sub->select(DB::raw(1))->from('product_units')
                    ->whereColumn('product_units.variant_id', 'product_variants.id')->where('product_units.barcode', $word)));
        }

        if ($this->categoryFilter !== '') {
            $id = (int) $this->categoryFilter;
            $ids = $categories->firstWhere('id', $id)?->children->pluck('id')->push($id) ?? collect([$id]);
            $query->whereIn('products.category_id', $ids);
        }

        match ($this->stockFilter) {
            'out' => $query->whereRaw("{$onHand} <= 0"),
            'low' => $query->whereRaw("{$onHand} > 0 AND {$alert} > 0 AND {$onHand} <= {$alert}", [$default, $default]),
            'reorder' => $query->whereRaw("({$onHand} <= 0 OR ({$alert} > 0 AND {$onHand} <= {$alert}))", [$default, $default]),
            default => null,
        };

        $summary = DB::query()->fromSub(
            $this->baseQuery($default)
                ->leftJoin('product_units as pu', fn ($join) => $join->on('pu.variant_id', '=', 'product_variants.id')->where('pu.is_base', true))
                ->selectRaw("{$onHand} AS on_hand, {$alert} AS alert_level, product_variants.avg_cost, pu.retail_price", [$default]),
            'stock'
        )->selectRaw('COUNT(*) AS items')
            ->selectRaw('SUM(on_hand <= 0) AS out_count')
            ->selectRaw('SUM(on_hand > 0 AND alert_level > 0 AND on_hand <= alert_level) AS low_count')
            ->selectRaw('SUM(CASE WHEN on_hand > 0 THEN on_hand * avg_cost ELSE 0 END) AS cost_value')
            ->selectRaw('SUM(CASE WHEN on_hand > 0 THEN on_hand * COALESCE(retail_price, 0) ELSE 0 END) AS retail_value')
            ->first();

        return view('livewire.shop.inventory.stock', [
            'variants' => $this->applySorting($query)->orderBy('product_variants.sort_order')->paginate(25),
            'categories' => $categories,
            'summary' => $summary,
            'canSeeCost' => auth('web')->user()->can('products.view-cost'),
        ]);
    }
}
