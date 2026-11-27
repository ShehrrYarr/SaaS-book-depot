<?php

namespace App\Livewire\Shop\Reports;

use App\Livewire\Concerns\WithReportPeriod;
use App\Services\Reports\CashBankReport;
use App\Support\Reports\Spreadsheet;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Each cash and bank account over a period, from its ledger (permission: accounts.view). */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Cash & bank summary')]
class CashBank extends Component
{
    use WithReportPeriod;

    public function export(CashBankReport $report): BinaryFileResponse
    {
        $period = $this->reportPeriod();
        $summary = $report->summary($period);
        $n = fn ($value) => Spreadsheet::number($value);

        $rows = array_map(fn (array $row) => [
            'name' => $row['account']->name,
            'opening' => $n($row['opening']),
            'in' => $n($row['in']),
            'out' => $n($row['out']),
            'closing' => $n($row['closing']),
        ], $summary['accounts']);

        $rows[] = ['name' => ''];
        $rows[] = ['name' => 'All accounts, by kind'];
        foreach ($summary['types'] as $type) {
            $rows[] = ['name' => $type['type']->label(), 'in' => $n($type['in']), 'out' => $n($type['out']), 'closing' => $n($type['net'])];
        }

        return Spreadsheet::download('Cash and bank summary', ['Period: '.$period->label(), 'For kinds of movement, the last column is the net.'], [
            'name' => 'Account', 'opening:money' => 'Opening balance', 'in:money' => 'Money in', 'out:money' => 'Money out', 'closing:money' => 'Closing balance',
        ], $rows, [
            'name' => 'Total',
            'opening' => $n($summary['totals']['opening']),
            'in' => $n($summary['totals']['in']),
            'out' => $n($summary['totals']['out']),
            'closing' => $n($summary['totals']['closing']),
        ]);
    }

    public function render(CashBankReport $report): View
    {
        $period = $this->reportPeriod();

        return view('livewire.shop.reports.cash-bank', ['range' => $period, 'summary' => $report->summary($period)]);
    }
}
