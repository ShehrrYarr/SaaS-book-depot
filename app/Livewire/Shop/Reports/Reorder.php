<?php

namespace App\Livewire\Shop\Reports;

use App\Models\Category;
use App\Models\PurchaseBillItem;
use App\Services\Reports\StockReports;
use App\Support\Decimal;
use App\Support\Reports\Spreadsheet;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Items at or below their alert level, or out of stock, with the last 30
 * days' sales and where they were last bought (permission: reports.view;
 * the last cost needs products.view-cost).
 */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Low stock & reorder')]
class Reorder extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'category', except: '')]
    public string $categoryFilter = '';

    /** reorder (low or out) | low | out */
    #[Url(except: 'reorder')]
    public string $show = 'reorder';

    /** name | sold (fastest selling first) | stock (least first) */
    #[Url(except: 'sold')]
    public string $sort = 'sold';

    public function updated(): void
    {
        $this->resetPage();
    }

    private function query(StockReports $reports)
    {
        $query = $reports->reorder($this->search, $this->categoryFilter !== '' ? (int) $this->categoryFilter : null, $this->show);

        match ($this->sort) {
            'name' => $query->orderBy('products.name'),
            'stock' => $query->orderBy('on_hand')->orderBy('products.name'),
            default => $query->orderByDesc('sold_30')->orderBy('on_hand')->orderBy('products.name'),
        };

        return $query->orderBy('product_variants.sort_order');
    }

    /** @return Collection<int, PurchaseBillItem> the last purchase of each variant on the page, by bill item id */
    private function lastPurchases(iterable $variants): Collection
    {
        $ids = collect($variants)->pluck('last_bill_item_id')->filter()->all();

        return PurchaseBillItem::query()->whereIn('id', $ids)->with('bill.supplier')->get()->keyBy('id');
    }

    /** Days the stock lasts at the last 30 days' rate, or null when nothing sold. */
    public static function daysLeft(string $onHand, string $sold30): ?int
    {
        if (! Decimal::isPositive($sold30)) {
            return null;
        }
        if (! Decimal::isPositive($onHand)) {
            return 0;
        }

        return (int) floor((float) Decimal::div(Decimal::mul($onHand, 30), $sold30));
    }

    public function export(StockReports $reports): BinaryFileResponse
    {
        $variants = $this->query($reports)->get();
        $purchases = $this->lastPurchases($variants);
        $cost = Auth::guard('web')->user()->can('products.view-cost');

        $rows = $variants->map(function ($variant) use ($purchases, $cost) {
            $purchase = $purchases->get($variant->last_bill_item_id);

            return [
                'name' => $variant->displayName(),
                'sku' => $variant->sku,
                'unit' => $variant->product->baseUnit?->short_name,
                'on_hand' => Spreadsheet::number($variant->on_hand),
                'alert' => Spreadsheet::number($variant->alert_level),
                'sold' => Spreadsheet::number($variant->sold_30),
                'days' => self::daysLeft($variant->on_hand, $variant->sold_30),
                'supplier' => $purchase?->bill?->supplier?->name,
                'last_bought' => $purchase?->bill?->bill_date?->format('d/m/Y'),
                'last_cost' => $cost && $purchase ? Spreadsheet::number($purchase->landed_cost) : null,
            ];
        });

        $headings = [
            'name' => 'Item', 'sku' => 'SKU', 'unit' => 'Unit', 'on_hand:qty' => 'In stock', 'alert:qty' => 'Alert level',
            'sold:qty' => 'Sold (30 days)', 'days' => 'Days left', 'supplier' => 'Last supplier', 'last_bought' => 'Last bought',
        ];
        if ($cost) {
            $headings['last_cost:money'] = 'Last cost (per base unit)';
        }

        return Spreadsheet::download('Low stock and reorder', ['As of '.now()->format('j M Y')], $headings, $rows);
    }

    public function render(StockReports $reports): View
    {
        $variants = $this->query($reports)->paginate(25);

        return view('livewire.shop.reports.reorder', [
            'variants' => $variants,
            'purchases' => $this->lastPurchases($variants->items()),
            'canSeeCost' => Auth::guard('web')->user()->can('products.view-cost'),
            'categories' => Category::tree(),
        ]);
    }
}
