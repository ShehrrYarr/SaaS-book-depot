<?php

namespace App\Livewire\Shop\Reports;

use App\Livewire\Concerns\WithReportPeriod;
use App\Services\Reports\ProfitAndLoss;
use App\Support\Decimal;
use App\Support\Reports\Period;
use App\Support\Reports\Spreadsheet;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Revenue, cost of goods, expenses and net profit (permission: reports.financial). */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Profit & loss')]
class ProfitLoss extends Component
{
    use WithReportPeriod;

    public function export(ProfitAndLoss $report): BinaryFileResponse
    {
        $period = $this->reportPeriod();

        return Spreadsheet::download('Profit and loss', ['Period: '.$period->label()], [
            'line' => 'Line', 'amount:money' => 'Amount',
        ], $this->lines($report->statement($period)));
    }

    /**
     * The statement as rows (positive adds to profit, negative takes away).
     *
     * @return list<array{line: string, amount: ?float}>
     */
    private function lines(array $s): array
    {
        $n = fn (string $value) => Spreadsheet::number($value);
        $rows = [
            ['line' => 'Sales (without GST, after discounts)', 'amount' => $n($s['sales'])],
            ['line' => 'Less customer returns', 'amount' => $n(Decimal::negate($s['returns']))],
            ['line' => 'Revenue', 'amount' => $n($s['revenue'])],
            ['line' => 'Less cost of goods sold', 'amount' => $n(Decimal::negate($s['cost']))],
            ['line' => 'Gross profit', 'amount' => $n($s['gross'])],
        ];
        foreach ($s['expenses'] as $expense) {
            $rows[] = ['line' => 'Expense: '.$expense['name'], 'amount' => $n(Decimal::negate($expense['amount']))];
        }

        return array_merge($rows, [
            ['line' => 'Discounts given on customer payments', 'amount' => $n(Decimal::negate($s['discounts_given']))],
            ['line' => 'Discounts received from suppliers', 'amount' => $n($s['discounts_received'])],
            ['line' => 'Stock adjustments', 'amount' => $n($s['adjustments'])],
            ['line' => 'Stock written off', 'amount' => $n($s['write_offs'])],
            ['line' => 'Net profit', 'amount' => $n($s['net'])],
            ['line' => ''],
            ['line' => 'GST charged on sales (not income)', 'amount' => $n($s['tax'])],
        ]);
    }

    public function render(ProfitAndLoss $report): View
    {
        $period = $this->reportPeriod();
        $statement = $report->statement($period);

        // Gross and net profit for each of the last six months, for the trend chart.
        $months = collect(range(5, 0))->map(function (int $back) use ($report) {
            $month = now()->startOfMonth()->subMonthsNoOverflow($back)->toImmutable();
            $s = $report->statement(Period::between($month, $back === 0 ? now()->toImmutable() : $month->endOfMonth()));

            return ['label' => $month->format('M Y'), 'revenue' => (float) $s['revenue'], 'gross' => (float) $s['gross'], 'net' => (float) $s['net']];
        });

        return view('livewire.shop.reports.profit-loss', ['range' => $period, 's' => $statement, 'months' => $months]);
    }
}
