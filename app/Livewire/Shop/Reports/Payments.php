<?php

namespace App\Livewire\Shop\Reports;

use App\Livewire\Concerns\WithReportPeriod;
use App\Services\Reports\PaymentsReport;
use App\Support\Reports\Spreadsheet;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** How sales were paid, and money received from and refunded to customers (permission: reports.view). */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Payment methods')]
class Payments extends Component
{
    use WithReportPeriod;

    public function export(PaymentsReport $report): BinaryFileResponse
    {
        $period = $this->reportPeriod();
        $summary = $report->summary($period);
        $row = fn (string $name, array $figures) => [
            'name' => $name,
            'sales' => Spreadsheet::number($figures['sales']),
            'received' => Spreadsheet::number($figures['received']),
            'refunds' => Spreadsheet::number($figures['refunds']),
            'net' => Spreadsheet::number($figures['net']),
        ];

        $rows = [];
        foreach ($summary['methods'] as $method) {
            $rows[] = $row($method['label'], $method);
        }
        $rows[] = ['name' => ''];
        $rows[] = ['name' => 'By account'];
        foreach ($summary['accounts'] as $account) {
            $rows[] = $row($account['account']->name, $account);
        }
        $rows[] = ['name' => ''];
        $rows[] = ['name' => 'Sales not paid in money'];
        $rows[] = ['name' => 'Put on customers’ accounts', 'sales' => Spreadsheet::number($summary['sales']['credit'])];
        $rows[] = ['name' => 'Paid with returned goods (exchanges)', 'sales' => Spreadsheet::number($summary['sales']['exchange'])];
        $rows[] = ['name' => 'Returns taken off customers’ accounts', 'refunds' => Spreadsheet::number($summary['returns']['credited'])];

        return Spreadsheet::download('Payment methods', ['Period: '.$period->label()], [
            'name' => 'Method', 'sales:money' => 'Taken for sales', 'received:money' => 'Received on account',
            'refunds:money' => 'Refunded', 'net:money' => 'Net money in',
        ], $rows, $row('Total money', $summary['money']));
    }

    public function render(PaymentsReport $report): View
    {
        $period = $this->reportPeriod();
        $summary = $report->summary($period);

        $chart = collect($summary['methods'])->map(fn (array $method) => ['label' => $method['label'], 'value' => (float) $method['sales']])
            ->push(['label' => 'On account', 'value' => (float) $summary['sales']['credit']])
            ->push(['label' => 'Exchange', 'value' => (float) $summary['sales']['exchange']])
            ->filter(fn (array $slice) => $slice['value'] > 0)->values();

        return view('livewire.shop.reports.payments', ['range' => $period, 'summary' => $summary, 'chart' => $chart]);
    }
}
