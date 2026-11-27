<?php

namespace App\Livewire\Shop\Reports;

use App\Livewire\Concerns\WithReportPeriod;
use App\Models\Category;
use App\Services\Reports\ItemSalesReport;
use App\Support\Reports\Spreadsheet;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * What sold, by item or category (permission: reports.view). Cost, profit
 * and margin appear only with reports.financial.
 */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Sales by item')]
class Items extends Component
{
    use WithPagination, WithReportPeriod;

    /** item | category */
    #[Url(except: 'item')]
    public string $by = 'item';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'category', except: '')]
    public string $categoryFilter = '';

    #[Url(except: 'revenue')]
    public string $sort = 'revenue';

    #[Url(except: 'desc')]
    public string $direction = 'desc';

    public function updated(string $property): void
    {
        if (in_array($property, ['by', 'search', 'categoryFilter'], true)) {
            $this->resetPage();
        }
    }

    public function sortBy(string $column): void
    {
        if (! array_key_exists($column, ItemSalesReport::SORTS) || (in_array($column, ['profit', 'margin'], true) && ! $this->canSeeProfit())) {
            return;
        }

        $this->direction = $this->sort === $column && $this->direction === 'desc' ? 'asc' : ($column === 'name' ? 'asc' : 'desc');
        $this->sort = $column;
        $this->resetPage();
    }

    private function canSeeProfit(): bool
    {
        return Auth::guard('web')->user()->can('reports.financial');
    }

    private function activeSort(): string
    {
        return ! $this->canSeeProfit() && in_array($this->sort, ['profit', 'margin'], true) ? 'revenue' : $this->sort;
    }

    private function category(): ?int
    {
        return $this->categoryFilter !== '' ? (int) $this->categoryFilter : null;
    }

    public function export(ItemSalesReport $report): BinaryFileResponse
    {
        $period = $this->reportPeriod();
        $profit = $this->canSeeProfit();
        $byCategory = $this->by === 'category';

        $rows = $report->query($period, $this->by, $this->search, $this->category(), $this->activeSort(), $this->direction)->get()
            ->map(function ($row) use ($profit, $byCategory) {
                $figures = ItemSalesReport::finish($row->sold, $row->returned, $row->revenue, $row->cost);

                return array_filter([
                    'name' => $byCategory ? ($row->parent ? "{$row->parent} › {$row->name}" : $row->name) : $row->name,
                    'category' => $byCategory ? null : ($row->parent ? "{$row->parent} › {$row->category}" : $row->category),
                    'items' => $byCategory ? (int) $row->items : null,
                    'unit' => $byCategory ? null : (string) $row->unit,
                    'sold' => Spreadsheet::number($figures['sold']),
                    'returned' => Spreadsheet::number($figures['returned']),
                    'revenue' => Spreadsheet::number($figures['revenue']),
                    'cost' => $profit ? Spreadsheet::number($figures['cost']) : null,
                    'profit' => $profit ? Spreadsheet::number($figures['profit']) : null,
                    'margin' => $profit ? Spreadsheet::number($figures['margin']) : null,
                ], fn ($value) => $value !== null);
            });

        $totals = $report->totals($period, $this->search, $this->category());

        $headings = $byCategory
            ? ['name' => 'Category', 'items' => 'Items']
            : ['name' => 'Item', 'category' => 'Category', 'unit' => 'Unit'];
        $headings += ['sold:qty' => 'Sold', 'returned:qty' => 'Returned', 'revenue:money' => 'Revenue (without GST)'];
        if ($profit) {
            $headings += ['cost:money' => 'Cost of goods', 'profit:money' => 'Profit', 'margin:qty' => 'Margin %'];
        }

        return Spreadsheet::download($profit ? 'Sales and profit by '.$this->by : 'Sales by '.$this->by, ['Period: '.$period->label()], $headings, $rows, array_filter([
            'name' => 'Total',
            'sold' => $byCategory ? null : Spreadsheet::number($totals['sold']),
            'returned' => $byCategory ? null : Spreadsheet::number($totals['returned']),
            'revenue' => Spreadsheet::number($totals['revenue']),
            'cost' => $profit ? Spreadsheet::number($totals['cost']) : null,
            'profit' => $profit ? Spreadsheet::number($totals['profit']) : null,
            'margin' => $profit ? Spreadsheet::number($totals['margin']) : null,
        ], fn ($value) => $value !== null));
    }

    public function render(ItemSalesReport $report): View
    {
        $period = $this->reportPeriod();
        $profit = $this->canSeeProfit();
        $rows = $report->query($period, $this->by, $this->search, $this->category(), $this->activeSort(), $this->direction)->paginate(25);

        // Rounded figures for each row on the page; cost never leaves the server without permission.
        $rows->setCollection($rows->getCollection()->map(function ($row) use ($profit) {
            $figures = ItemSalesReport::finish($row->sold, $row->returned, $row->revenue, $row->cost);
            if (! $profit) {
                $figures['cost'] = $figures['profit'] = $figures['margin'] = null;
            }

            return (object) array_merge((array) $row, $figures);
        }));

        $totals = $report->totals($period, $this->search, $this->category());
        if (! $profit) {
            $totals['cost'] = $totals['profit'] = $totals['margin'] = null;
        }

        return view('livewire.shop.reports.items', [
            'range' => $period,
            'rows' => $rows,
            'totals' => $totals,
            'profit' => $profit,
            'categories' => Category::tree(),
            'activeSort' => $this->activeSort(),
        ])->title($profit ? 'Sales & profit by item' : 'Sales by item');
    }
}
