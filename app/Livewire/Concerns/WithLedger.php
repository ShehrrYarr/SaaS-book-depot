<?php

namespace App\Livewire\Concerns;

use App\Support\DateInput;
use App\Support\Decimal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/**
 * A ledger (account or party) listed newest first, with each row's running
 * balance worked out from the whole ledger in date order, and an optional
 * date range with the balance at its start and end.
 */
trait WithLedger
{
    use WithPagination;

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    public function updatedFrom(): void
    {
        $this->resetPage();
    }

    public function updatedTo(): void
    {
        $this->resetPage();
    }

    public function clearDates(): void
    {
        $this->reset('from', 'to');
        $this->resetPage();
    }

    /**
     * @param  Builder  $query  every row of this ledger (rows have entry_date, id and a signed amount)
     * @return array{rows: LengthAwarePaginator, opening: ?string, closing: string, filtered: bool}
     */
    protected function ledger(Builder $query, int $perPage = 25): array
    {
        $from = DateInput::parse($this->from);
        $to = DateInput::parse($this->to);

        $rows = (clone $query)
            ->when($from, fn ($q) => $q->where('entry_date', '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->where('entry_date', '<=', $to->toDateString()))
            ->orderByDesc('entry_date')->orderByDesc('id')
            ->paginate($perPage);

        if ($rows->isNotEmpty()) {
            $top = $rows->first();
            $date = $top->entry_date->toDateString();
            $balance = (string) (clone $query)->where(fn ($q) => $q->where('entry_date', '<', $date)
                ->orWhere(fn ($same) => $same->where('entry_date', $date)->where('id', '<=', $top->id)))->sum('amount');

            foreach ($rows as $row) {
                $row->setAttribute('running_balance', Decimal::round($balance, 2));
                $balance = Decimal::sub($balance, $row->amount);
            }
        }

        $sumUntil = fn (?string $date, bool $inclusive) => Decimal::round((string) (clone $query)
            ->when($date, fn ($q) => $q->where('entry_date', $inclusive ? '<=' : '<', $date))->sum('amount'), 2);

        return [
            'rows' => $rows,
            'opening' => $from ? $sumUntil($from->toDateString(), false) : null,
            'closing' => $sumUntil($to?->toDateString(), true),
            'filtered' => $from !== null || $to !== null,
        ];
    }
}
