<?php

namespace App\Services\Reports;

use App\Enums\AccountTransactionType;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Support\Decimal;
use App\Support\Reports\Period;

/**
 * Each cash and bank account over a period, straight from its ledger:
 * balance at the start, money in and out by kind, balance at the end.
 * Voids show as they happened (the original row, then its reversal on the
 * day of the void), exactly as in the account's ledger.
 */
final class CashBankReport
{
    /**
     * @return array{
     *     accounts: list<array{account: Account, opening: string, in: string, out: string, closing: string}>,
     *     types: list<array{type: AccountTransactionType, in: string, out: string, net: string}>,
     *     totals: array{opening: string, in: string, out: string, closing: string},
     * }
     */
    public function summary(Period $period): array
    {
        $from = $period->fromDate();
        $to = $period->toDate();

        $perAccount = AccountTransaction::query()
            ->where('entry_date', '<=', $to)
            ->groupBy('account_id')
            ->selectRaw('account_id')
            ->selectRaw('SUM(CASE WHEN entry_date < ? THEN amount ELSE 0 END) AS opening', [$from])
            ->selectRaw('SUM(CASE WHEN entry_date >= ? AND amount > 0 THEN amount ELSE 0 END) AS money_in', [$from])
            ->selectRaw('SUM(CASE WHEN entry_date >= ? AND amount < 0 THEN -amount ELSE 0 END) AS money_out', [$from])
            ->toBase()->get()->keyBy('account_id');

        $accounts = [];
        foreach (Account::query()->orderByDesc('is_system')->orderBy('sort_order')->orderBy('name')->get() as $account) {
            $row = $perAccount->get($account->id);
            if ($row === null && ! $account->is_active) {
                continue;
            }

            $opening = Decimal::round($row->opening ?? '0');
            $in = Decimal::round($row->money_in ?? '0');
            $out = Decimal::round($row->money_out ?? '0');

            $accounts[] = [
                'account' => $account,
                'opening' => $opening,
                'in' => $in,
                'out' => $out,
                'closing' => Decimal::round(Decimal::sub(Decimal::add($opening, $in), $out)),
            ];
        }

        $types = AccountTransaction::query()
            ->whereBetween('entry_date', [$from, $to])
            ->groupBy('type')
            ->selectRaw('type')
            ->selectRaw('SUM(CASE WHEN amount > 0 THEN amount ELSE 0 END) AS money_in')
            ->selectRaw('SUM(CASE WHEN amount < 0 THEN -amount ELSE 0 END) AS money_out')
            ->toBase()->get()
            ->filter(fn ($row) => AccountTransactionType::tryFrom($row->type) !== null)
            ->map(fn ($row) => [
                'type' => AccountTransactionType::from($row->type),
                'in' => Decimal::round($row->money_in),
                'out' => Decimal::round($row->money_out),
                'net' => Decimal::round(Decimal::sub($row->money_in, $row->money_out)),
            ])
            ->sortBy(fn (array $row) => array_search($row['type'], AccountTransactionType::cases(), true))
            ->values()->all();

        return [
            'accounts' => $accounts,
            'types' => $types,
            'totals' => [
                'opening' => Decimal::round(Decimal::sum(array_column($accounts, 'opening'))),
                'in' => Decimal::round(Decimal::sum(array_column($accounts, 'in'))),
                'out' => Decimal::round(Decimal::sum(array_column($accounts, 'out'))),
                'closing' => Decimal::round(Decimal::sum(array_column($accounts, 'closing'))),
            ],
        ];
    }
}
