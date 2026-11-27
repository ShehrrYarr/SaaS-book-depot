<?php

namespace App\Services\Reports;

use App\Models\Customer;
use App\Models\PartyLedgerEntry;
use App\Models\Supplier;
use App\Support\Decimal;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Receivable (customers and schools) and payable (suppliers) aging, worked
 * out from each party's ledger as of a date. Payments, returns and other
 * credits settle the oldest charges first; whatever is still unpaid is aged
 * by how many days ago it was charged. A document that was voided (its
 * rows and their reversal add up to nothing) is left out altogether, so
 * the void doesn't settle some older charge instead.
 */
final class AgingReport
{
    public const BUCKETS = [
        'current' => '0–30 days',
        'days_31' => '31–60 days',
        'days_61' => '61–90 days',
        'days_90' => 'Over 90 days',
    ];

    /** Parties whose ledgers are read at a time. */
    private const CHUNK = 200;

    /**
     * Every party owing (customers) or owed (suppliers) as of the date, with
     * the unpaid amount split by age.
     *
     * @param  class-string<Customer|Supplier>  $partyClass
     * @return Collection<int, array{party: Customer|Supplier, balance: string, buckets: array<string, string>, oldest: ?CarbonImmutable}>
     */
    public function parties(string $partyClass, CarbonInterface $asOf): Collection
    {
        $morph = (new $partyClass)->getMorphClass();
        $asOf = CarbonImmutable::parse($asOf)->startOfDay();

        $balances = PartyLedgerEntry::query()
            ->where('party_type', $morph)
            ->where('entry_date', '<=', $asOf->toDateString())
            ->groupBy('party_id')
            ->havingRaw('SUM(amount) > 0')
            ->selectRaw('party_id, SUM(amount) AS balance')
            ->toBase()->pluck('balance', 'party_id');

        $rows = collect();

        foreach ($balances->keys()->chunk(self::CHUNK) as $ids) {
            $parties = $partyClass::query()->whereIn('id', $ids->all())->get()->keyBy('id');
            $entries = PartyLedgerEntry::query()
                ->where('party_type', $morph)->whereIn('party_id', $ids->all())
                ->where('entry_date', '<=', $asOf->toDateString())
                ->orderBy('entry_date')->orderBy('id')
                ->toBase()->get(['party_id', 'entry_date', 'amount', 'reference_type', 'reference_id', 'is_reversal'])
                ->groupBy('party_id');

            foreach ($ids as $id) {
                $party = $parties->get($id);
                if (! $party instanceof Model) {
                    continue;
                }

                $aged = $this->age($entries->get($id, collect())->all(), $asOf);
                $rows->push(['party' => $party, 'balance' => Decimal::round($balances[$id])] + $aged);
            }
        }

        return $rows;
    }

    /** @param  Collection<int, array{buckets: array<string, string>, balance: string}>  $rows */
    public function totals(Collection $rows): array
    {
        $totals = ['balance' => Decimal::round(Decimal::sum($rows->pluck('balance')))];
        foreach (array_keys(self::BUCKETS) as $bucket) {
            $totals[$bucket] = Decimal::round(Decimal::sum($rows->pluck("buckets.{$bucket}")));
        }

        return $totals;
    }

    /**
     * Ages one party's ledger rows (oldest first).
     *
     * @param  list<object{entry_date: string, amount: string, reference_type: ?string, reference_id: ?int, is_reversal: int|bool}>  $entries
     * @return array{buckets: array<string, string>, oldest: ?CarbonImmutable}
     */
    public function age(array $entries, CarbonInterface $asOf): array
    {
        $entries = $this->withoutVoided($entries);

        $open = []; // unpaid charges, oldest first: [date, remaining]
        $advance = '0'; // credit not yet used against a charge

        foreach ($entries as $entry) {
            $amount = Decimal::of($entry->amount);

            if (Decimal::isPositive($amount)) {
                if (Decimal::isPositive($advance)) {
                    $used = Decimal::cmp($advance, $amount) >= 0 ? $amount : $advance;
                    $advance = Decimal::sub($advance, $used);
                    $amount = Decimal::sub($amount, $used);
                }
                if (Decimal::isPositive($amount)) {
                    $open[] = [$entry->entry_date, $amount];
                }

                continue;
            }

            $credit = Decimal::abs($amount);
            while (Decimal::isPositive($credit) && $open !== []) {
                $remaining = $open[0][1];
                if (Decimal::cmp($credit, $remaining) >= 0) {
                    $credit = Decimal::sub($credit, $remaining);
                    array_shift($open);
                } else {
                    $open[0][1] = Decimal::sub($remaining, $credit);
                    $credit = '0';
                }
            }
            $advance = Decimal::add($advance, $credit);
        }

        $buckets = array_fill_keys(array_keys(self::BUCKETS), '0');
        foreach ($open as [$date, $remaining]) {
            $days = (int) CarbonImmutable::parse($date)->startOfDay()->diffInDays($asOf, false);
            $bucket = match (true) {
                $days <= 30 => 'current',
                $days <= 60 => 'days_31',
                $days <= 90 => 'days_61',
                default => 'days_90',
            };
            $buckets[$bucket] = Decimal::add($buckets[$bucket], $remaining);
        }

        return [
            'buckets' => array_map(fn (string $value) => Decimal::round($value), $buckets),
            'oldest' => $open !== [] ? CarbonImmutable::parse($open[0][0]) : null,
        ];
    }

    /**
     * Drops every row of a document that was voided: its rows (the
     * original and the reversal) add up to nothing.
     *
     * @param  list<object>  $entries
     * @return list<object>
     */
    private function withoutVoided(array $entries): array
    {
        $reversed = [];
        foreach ($entries as $entry) {
            if ($entry->is_reversal && $entry->reference_type !== null) {
                $reversed[$entry->reference_type.'#'.$entry->reference_id] = '0';
            }
        }

        if ($reversed === []) {
            return $entries;
        }

        foreach ($entries as $entry) {
            $key = $entry->reference_type.'#'.$entry->reference_id;
            if (isset($reversed[$key])) {
                $reversed[$key] = Decimal::add($reversed[$key], $entry->amount);
            }
        }

        return array_values(array_filter($entries, function ($entry) use ($reversed) {
            $key = $entry->reference_type.'#'.$entry->reference_id;

            return ! (isset($reversed[$key]) && Decimal::isZero($reversed[$key]));
        }));
    }
}
