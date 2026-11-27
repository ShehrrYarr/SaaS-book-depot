<?php

namespace App\Services\Reports;

use App\Enums\PaymentMethod;
use App\Models\Account;
use App\Models\Payment;
use App\Support\Decimal;
use App\Support\Reports\Period;

/**
 * How the period's sales were paid (cash, card, bank transfer, on account,
 * goods returned in an exchange), plus money received from customers
 * against their accounts and refunds paid out. Voided documents never count.
 */
final class PaymentsReport
{
    public function __construct(private readonly SalesReport $sales) {}

    /**
     * @return array{
     *     methods: array<string, array{label: string, sales: string, received: string, refunds: string, net: string}>,
     *     accounts: list<array{account: Account, sales: string, received: string, refunds: string, net: string}>,
     *     sales: array{total: string, paid: string, credit: string, exchange: string},
     *     returns: array{total: string, refunded: string, credited: string, exchanged: string},
     *     money: array{sales: string, received: string, refunds: string, net: string},
     * }
     */
    public function summary(Period $period): array
    {
        $cells = []; // "accountId|method" => [sales, received, refunds]
        $add = function (int $accountId, string $method, string $column, string $amount) use (&$cells) {
            $key = "{$accountId}|{$method}";
            $cells[$key] ??= ['account_id' => $accountId, 'method' => $method, 'sales' => '0', 'received' => '0', 'refunds' => '0'];
            $cells[$key][$column] = Decimal::add($cells[$key][$column], $amount);
        };

        $this->sales->sales($period)->join('sale_payments as sp', 'sp.sale_id', '=', 'sales.id')
            ->selectRaw('sp.account_id, sp.method, SUM(sp.amount) AS amount')->groupBy('sp.account_id', 'sp.method')
            ->toBase()->get()->each(fn ($row) => $add((int) $row->account_id, $row->method, 'sales', (string) $row->amount));

        $this->sales->returns($period)->join('sale_return_refunds as rr', 'rr.sale_return_id', '=', 'sale_returns.id')
            ->selectRaw('rr.account_id, rr.method, SUM(rr.amount) AS amount')->groupBy('rr.account_id', 'rr.method')
            ->toBase()->get()->each(fn ($row) => $add((int) $row->account_id, $row->method, 'refunds', (string) $row->amount));

        Payment::query()->notVoided()->where('party_type', 'customer')
            ->whereBetween('payment_date', [$period->fromDate(), $period->toDate()])
            ->selectRaw('account_id, method, direction, SUM(amount) AS amount')->groupBy('account_id', 'method', 'direction')
            ->toBase()->get()->each(fn ($row) => $add((int) $row->account_id, $row->method, $row->direction === 'in' ? 'received' : 'refunds', (string) $row->amount));

        $finish = fn (array $row) => [
            'sales' => Decimal::round($row['sales']),
            'received' => Decimal::round($row['received']),
            'refunds' => Decimal::round($row['refunds']),
            'net' => Decimal::round(Decimal::sub(Decimal::add($row['sales'], $row['received']), $row['refunds'])),
        ];

        $methods = [];
        foreach (PaymentMethod::cases() as $method) {
            $rows = array_filter($cells, fn (array $cell) => $cell['method'] === $method->value);
            $methods[$method->value] = ['label' => $method->label()] + $finish([
                'sales' => Decimal::sum(array_column($rows, 'sales')),
                'received' => Decimal::sum(array_column($rows, 'received')),
                'refunds' => Decimal::sum(array_column($rows, 'refunds')),
            ]);
        }

        $accounts = [];
        $accountIds = array_unique(array_column($cells, 'account_id'));
        foreach (Account::query()->whereIn('id', $accountIds)->orderByDesc('is_system')->orderBy('sort_order')->orderBy('name')->get() as $account) {
            $rows = array_filter($cells, fn (array $cell) => $cell['account_id'] === $account->id);
            $accounts[] = ['account' => $account] + $finish([
                'sales' => Decimal::sum(array_column($rows, 'sales')),
                'received' => Decimal::sum(array_column($rows, 'received')),
                'refunds' => Decimal::sum(array_column($rows, 'refunds')),
            ]);
        }

        $sale = $this->sales->sales($period)
            ->selectRaw('COALESCE(SUM(sales.total), 0) AS total, COALESCE(SUM(sales.paid), 0) AS paid')
            ->selectRaw('COALESCE(SUM(sales.credit), 0) AS credit, COALESCE(SUM(sales.exchange_credit), 0) AS exchange')
            ->toBase()->first();

        $return = $this->sales->returns($period)
            ->selectRaw('COALESCE(SUM(sale_returns.total), 0) AS total, COALESCE(SUM(sale_returns.refunded), 0) AS refunded')
            ->selectRaw('COALESCE(SUM(sale_returns.credited), 0) AS credited, COALESCE(SUM(sale_returns.exchanged), 0) AS exchanged')
            ->toBase()->first();

        return [
            'methods' => $methods,
            'accounts' => $accounts,
            'sales' => [
                'total' => Decimal::round($sale->total),
                'paid' => Decimal::round($sale->paid),
                'credit' => Decimal::round($sale->credit),
                'exchange' => Decimal::round($sale->exchange),
            ],
            'returns' => [
                'total' => Decimal::round($return->total),
                'refunded' => Decimal::round($return->refunded),
                'credited' => Decimal::round($return->credited),
                'exchanged' => Decimal::round($return->exchanged),
            ],
            'money' => $finish([
                'sales' => Decimal::sum(array_column($cells, 'sales')),
                'received' => Decimal::sum(array_column($cells, 'received')),
                'refunds' => Decimal::sum(array_column($cells, 'refunds')),
            ]),
        ];
    }
}
