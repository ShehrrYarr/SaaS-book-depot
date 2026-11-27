<?php

namespace App\Livewire\Shop\Reports;

use App\Livewire\Concerns\WithReportPeriod;
use App\Services\Reports\SalesReport;
use App\Support\Decimal;
use App\Support\Reports\Spreadsheet;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Sales and returns by day, month or customer (permission: reports.view). */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Sales summary')]
class Sales extends Component
{
    use WithPagination, WithReportPeriod;

    /** date | customer */
    #[Url(except: 'date')]
    public string $by = 'date';

    /** For the date view: auto (by the period's length) | day | month */
    #[Url(except: 'auto')]
    public string $group = 'auto';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    /** For the customer view: '' everyone | school | customer */
    #[Url(except: '')]
    public string $type = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['by', 'search', 'type'], true)) {
            $this->resetPage();
        }
    }

    private function grouping(): string
    {
        return in_array($this->group, ['day', 'month'], true) ? $this->group : $this->reportPeriod()->grouping();
    }

    public function export(SalesReport $report): BinaryFileResponse
    {
        $period = $this->reportPeriod();
        $lines = ['Period: '.$period->label()];

        if ($this->by === 'customer') {
            $rows = $report->byCustomer($period, $this->search, $this->type)->map(fn (array $row) => [
                'name' => $row['customer']->is_walk_in ? 'Walk-in customers' : $row['customer']->name,
                'kind' => $row['customer']->is_walk_in ? '' : $row['customer']->type->label(),
                'phone' => (string) $row['customer']->phone,
                'invoices' => $row['invoices'],
                'sales' => Spreadsheet::number($row['sales']),
                'returns' => Spreadsheet::number($row['returns']),
                'net' => Spreadsheet::number($row['net']),
                'credit' => Spreadsheet::number($row['credit']),
            ]);

            return Spreadsheet::download('Sales by customer', $lines, [
                'name' => 'Customer or school', 'kind' => 'Type', 'phone' => 'Phone', 'invoices' => 'Invoices',
                'sales:money' => 'Sales', 'returns:money' => 'Returns', 'net:money' => 'Net sales', 'credit:money' => 'Put on account',
            ], $rows, [
                'name' => 'Total',
                'invoices' => $rows->sum('invoices'),
                'sales' => $rows->sum('sales'),
                'returns' => $rows->sum('returns'),
                'net' => $rows->sum('net'),
                'credit' => $rows->sum('credit'),
            ]);
        }

        $rows = collect($report->byDate($period, $this->grouping()))->map(fn (array $row) => [
            'label' => $row['label'],
            'invoices' => $row['invoices'],
            'sales' => Spreadsheet::number($row['sales']),
            'returns' => Spreadsheet::number($row['returns']),
            'net' => Spreadsheet::number($row['net']),
            'tax' => Spreadsheet::number($row['tax']),
        ]);
        $totals = $report->totals($period);

        return Spreadsheet::download('Sales summary', $lines, [
            'label' => $this->grouping() === 'month' ? 'Month' : 'Day', 'invoices' => 'Invoices', 'sales:money' => 'Sales',
            'returns:money' => 'Returns', 'net:money' => 'Net sales', 'tax:money' => 'GST in net sales',
        ], $rows, [
            'label' => 'Total',
            'invoices' => $totals['invoices'],
            'sales' => Spreadsheet::number($totals['sales']),
            'returns' => Spreadsheet::number($totals['returns']),
            'net' => Spreadsheet::number($totals['net']),
            'tax' => Spreadsheet::number($totals['tax']),
        ]);
    }

    public function render(SalesReport $report): View
    {
        $period = $this->reportPeriod();
        $totals = $report->totals($period);
        $previous = $report->totals($period->previous());

        $data = ['range' => $period, 'totals' => $totals, 'change' => $this->change($totals['net'], $previous['net']), 'previous' => $previous];

        if ($this->by === 'customer') {
            $rows = $report->byCustomer($period, $this->search, $this->type);
            $page = $this->getPage();
            $data['customers'] = new LengthAwarePaginator($rows->forPage($page, 25)->values(), $rows->count(), 25, $page, ['pageName' => 'page']);
            $data['customerTotals'] = [
                'invoices' => $rows->sum('invoices'),
                'sales' => Decimal::sum($rows->pluck('sales')),
                'returns' => Decimal::sum($rows->pluck('returns')),
                'net' => Decimal::sum($rows->pluck('net')),
                'credit' => Decimal::sum($rows->pluck('credit')),
            ];
        } else {
            $rows = $report->byDate($period, $this->grouping());
            $data['rows'] = array_reverse($rows); // newest first in the table
            $data['grouping'] = $this->grouping();
            $data['chart'] = [
                'labels' => array_values(array_column($rows, 'label')),
                'sales' => array_map(fn ($row) => (float) $row['sales'], array_values($rows)),
                'returns' => array_map(fn ($row) => (float) $row['returns'], array_values($rows)),
            ];
        }

        return view('livewire.shop.reports.sales', $data);
    }

    /** Percent change from the previous period, or null when there's nothing to compare with. */
    private function change(string $now, string $before): ?string
    {
        if (! Decimal::isPositive($before)) {
            return null;
        }

        return Decimal::round(Decimal::mul(Decimal::div(Decimal::sub($now, $before), $before), 100), 1);
    }
}
