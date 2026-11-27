<?php

namespace App\Livewire\Shop\Reports;

use App\Livewire\Concerns\WithReportPeriod;
use App\Models\Category;
use App\Services\Reports\StockReports;
use App\Support\Decimal;
use App\Support\Reports\Spreadsheet;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Each item's stock over a period: opening, purchases, sales, returns, adjustments, closing (permission: reports.view). */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Stock movement by item')]
class Movement extends Component
{
    use WithPagination, WithReportPeriod;

    public const SORTS = ['name' => 'products.name', 'sold' => 'm.sold', 'purchased' => 'm.purchased', 'closing' => 'm.closing'];

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'category', except: '')]
    public string $categoryFilter = '';

    /** Also list items that didn't move and have no stock. */
    #[Url(except: false)]
    public bool $all = false;

    #[Url(except: 'name')]
    public string $sort = 'name';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'categoryFilter', 'all', 'sort'], true)) {
            $this->resetPage();
        }
    }

    private function category(): ?int
    {
        return $this->categoryFilter !== '' ? (int) $this->categoryFilter : null;
    }

    private function query(StockReports $reports)
    {
        $column = self::SORTS[$this->sort] ?? 'products.name';

        // Sales are negative, so "most sold" is the smallest sum.
        return $reports->movement($this->reportPeriod(), $this->search, $this->category(), $this->all)
            ->orderBy($column, match ($this->sort) { 'sold' => 'asc', 'purchased', 'closing' => 'desc', default => 'asc' })
            ->orderBy('products.name')->orderBy('product_variants.sort_order');
    }

    public function export(StockReports $reports): BinaryFileResponse
    {
        $period = $this->reportPeriod();
        $n = fn ($value, bool $negate = false) => Spreadsheet::number($negate ? Decimal::negate($value) : $value);

        $rows = $this->query($reports)->get()->map(fn ($variant) => [
            'name' => $variant->displayName(),
            'sku' => $variant->sku,
            'unit' => $variant->product->baseUnit?->short_name,
            'opening' => $n($variant->opening),
            'purchased' => $n($variant->purchased),
            'customer_returns' => $n($variant->customer_returns),
            'sold' => $n($variant->sold, true),
            'supplier_returns' => $n($variant->supplier_returns, true),
            'adjusted' => $n(Decimal::add($variant->adjusted, $variant->opening_entered)),
            'written_off' => $n($variant->written_off, true),
            'closing' => $n($variant->closing),
        ]);
        $t = $reports->movementTotals($period, $this->search, $this->category(), $this->all);

        return Spreadsheet::download('Stock movement by item', ['Period: '.$period->label(), 'Quantities in base units; sold, returned to suppliers and written off are taken away.'], [
            'name' => 'Item', 'sku' => 'SKU', 'unit' => 'Unit', 'opening:qty' => 'Opening', 'purchased:qty' => 'Purchased',
            'customer_returns:qty' => 'Returned by customers', 'sold:qty' => 'Sold', 'supplier_returns:qty' => 'Returned to suppliers',
            'adjusted:qty' => 'Adjusted', 'written_off:qty' => 'Written off', 'closing:qty' => 'Closing',
        ], $rows, [
            'name' => 'Total',
            'opening' => $n($t->opening),
            'purchased' => $n($t->purchased),
            'customer_returns' => $n($t->customer_returns),
            'sold' => $n($t->sold, true),
            'supplier_returns' => $n($t->supplier_returns, true),
            'adjusted' => $n(Decimal::add($t->adjusted, $t->opening_entered)),
            'written_off' => $n($t->written_off, true),
            'closing' => $n($t->closing),
        ]);
    }

    public function render(StockReports $reports): View
    {
        $period = $this->reportPeriod();

        return view('livewire.shop.reports.movement', [
            'range' => $period,
            'variants' => $this->query($reports)->paginate(25),
            'totals' => $reports->movementTotals($period, $this->search, $this->category(), $this->all),
            'categories' => Category::tree(),
        ]);
    }
}
