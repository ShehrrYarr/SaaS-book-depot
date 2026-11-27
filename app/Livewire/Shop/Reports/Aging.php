<?php

namespace App\Livewire\Shop\Reports;

use App\Models\Customer;
use App\Models\Supplier;
use App\Services\Reports\AgingReport;
use App\Support\DateInput;
use App\Support\Reports\Spreadsheet;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Receivable aging (customers and schools) or payable aging (suppliers),
 * as of a date (permission: reports.financial).
 */
#[Layout('layouts::app', ['area' => 'shop'])]
class Aging extends Component
{
    use WithPagination;

    /** receivable | payable */
    #[Locked]
    public string $kind = 'receivable';

    #[Url(as: 'date', except: '')]
    public string $asOf = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    /** Receivables only: '' everyone | school | customer */
    #[Url(except: '')]
    public string $type = '';

    /** balance | days_90 | name */
    #[Url(except: 'balance')]
    public string $sort = 'balance';

    public function mount(string $kind): void
    {
        $this->kind = $kind === 'payable' ? 'payable' : 'receivable';
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    private function receivable(): bool
    {
        return $this->kind === 'receivable';
    }

    private function asOfDate(): CarbonImmutable
    {
        $date = DateInput::parse($this->asOf)?->toImmutable();

        return $date === null || $date->isFuture() ? CarbonImmutable::today() : $date;
    }

    /** @return Collection<int, array{party: Customer|Supplier, balance: string, buckets: array<string, string>, oldest: ?CarbonImmutable}> */
    private function rows(AgingReport $report): Collection
    {
        $rows = $report->parties($this->receivable() ? Customer::class : Supplier::class, $this->asOfDate());

        $search = mb_strtolower(trim($this->search));
        if ($search !== '') {
            $rows = $rows->filter(fn (array $row) => str_contains(mb_strtolower($row['party']->name), $search)
                || str_contains((string) $row['party']->phone, $search));
        }
        if ($this->receivable() && $this->type !== '') {
            $rows = $rows->filter(fn (array $row) => $this->type === 'school' ? $row['party']->isSchool() : ! $row['party']->isSchool());
        }

        $sorted = match ($this->sort) {
            'days_90' => $rows->sortByDesc(fn (array $row) => [(float) $row['buckets']['days_90'], (float) $row['balance']]),
            'name' => $rows->sortBy(fn (array $row) => mb_strtolower($row['party']->name)),
            default => $rows->sortByDesc(fn (array $row) => (float) $row['balance']),
        };

        return $sorted->values();
    }

    public function export(AgingReport $report): BinaryFileResponse
    {
        $rows = $this->rows($report);
        $totals = $report->totals($rows);

        $headings = ['name' => $this->receivable() ? 'Customer or school' : 'Supplier', 'phone' => 'Phone'];
        if ($this->receivable()) {
            $headings['limit:money'] = 'Credit limit';
        }
        $headings += ['balance:money' => $this->receivable() ? 'Owes' : 'Owed'];
        foreach (AgingReport::BUCKETS as $key => $label) {
            $headings["{$key}:money"] = $label;
        }
        $headings['oldest'] = 'Oldest unpaid';

        $data = $rows->map(fn (array $row) => [
            'name' => $row['party']->name,
            'phone' => (string) $row['party']->phone,
            'limit' => $this->receivable() ? Spreadsheet::number($row['party']->credit_limit) : null,
            'balance' => Spreadsheet::number($row['balance']),
            'oldest' => $row['oldest']?->format('d/m/Y'),
        ] + array_map(fn ($value) => Spreadsheet::number($value), $row['buckets']));

        return Spreadsheet::download($this->receivable() ? 'Receivable aging' : 'Payable aging', ['As of '.$this->asOfDate()->format('j M Y')], $headings, $data,
            ['name' => 'Total', 'balance' => Spreadsheet::number($totals['balance'])] + array_map(fn ($key) => Spreadsheet::number($totals[$key]), array_combine(array_keys(AgingReport::BUCKETS), array_keys(AgingReport::BUCKETS))));
    }

    public function render(AgingReport $report): View
    {
        $rows = $this->rows($report);
        $page = $this->getPage();
        $title = $this->receivable() ? 'Receivable aging' : 'Payable aging';

        return view('livewire.shop.reports.aging', [
            'title' => $title,
            'receivable' => $this->receivable(),
            'date' => $this->asOfDate(),
            'parties' => new LengthAwarePaginator($rows->forPage($page, 25)->values(), $rows->count(), 25, $page, ['pageName' => 'page']),
            'totals' => $report->totals($rows),
            'overLimit' => $this->receivable() ? $rows->filter(fn (array $row) => $row['party']->credit_limit !== null && (float) $row['balance'] > (float) $row['party']->credit_limit)->count() : 0,
        ])->title($title);
    }
}
