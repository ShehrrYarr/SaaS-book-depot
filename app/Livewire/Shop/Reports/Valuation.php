<?php

namespace App\Livewire\Shop\Reports;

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

/** What the stock is worth now, at average cost and at retail (permission: reports.financial). */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Stock valuation')]
class Valuation extends Component
{
    use WithPagination;

    public const SORTS = ['cost' => 'cost_value', 'retail' => 'retail_value', 'stock' => 'on_hand', 'name' => 'products.name'];

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'category', except: '')]
    public string $categoryFilter = '';

    #[Url(except: 'cost')]
    public string $sort = 'cost';

    public function updated(): void
    {
        $this->resetPage();
    }

    private function category(): ?int
    {
        return $this->categoryFilter !== '' ? (int) $this->categoryFilter : null;
    }

    private function query(StockReports $reports)
    {
        $column = self::SORTS[$this->sort] ?? 'cost_value';

        return $reports->valuation($this->search, $this->category())
            ->orderBy($column, $column === 'products.name' ? 'asc' : 'desc')
            ->orderBy('products.name')->orderBy('product_variants.sort_order');
    }

    public function export(StockReports $reports): BinaryFileResponse
    {
        $rows = $this->query($reports)->get()->map(fn ($variant) => [
            'name' => $variant->displayName(),
            'sku' => $variant->sku,
            'category' => $variant->product->category->fullName(),
            'on_hand' => Spreadsheet::number($variant->on_hand),
            'unit' => $variant->product->baseUnit?->short_name,
            'avg_cost' => Spreadsheet::number($variant->avg_cost),
            'cost_value' => Spreadsheet::number($variant->cost_value),
            'retail_price' => Spreadsheet::number($variant->retail_price),
            'retail_value' => Spreadsheet::number($variant->retail_value),
        ]);
        $totals = $reports->valuationSummary($this->search, $this->category())['totals'];

        return Spreadsheet::download('Stock valuation', ['As of '.now()->format('j M Y, g:i a')], [
            'name' => 'Item', 'sku' => 'SKU', 'category' => 'Category', 'on_hand:qty' => 'In stock', 'unit' => 'Unit',
            'avg_cost:money' => 'Average cost', 'cost_value:money' => 'Value at cost', 'retail_price:money' => 'Retail price', 'retail_value:money' => 'Value at retail',
        ], $rows, [
            'name' => 'Total',
            'cost_value' => Spreadsheet::number($totals->cost_value),
            'retail_value' => Spreadsheet::number($totals->retail_value),
        ]);
    }

    public function render(StockReports $reports): View
    {
        $summary = $reports->valuationSummary($this->search, $this->category());
        $totals = $summary['totals'];
        $profit = Decimal::sub($totals->retail_value, $totals->cost_value);

        return view('livewire.shop.reports.valuation', [
            'variants' => $this->query($reports)->paginate(25),
            'totals' => $totals,
            'profit' => $profit,
            'margin' => Decimal::isPositive($totals->retail_value) ? Decimal::round(Decimal::mul(Decimal::div($profit, $totals->retail_value), 100), 1) : null,
            'byCategory' => $summary['categories'],
            'categories' => Category::tree(),
        ]);
    }
}
