<?php

namespace App\Services\Sales;

use App\Enums\AccountTransactionType;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\SaleReturn;
use App\Models\Shift;
use App\Models\User;
use App\Support\Audit;
use App\Support\Decimal;
use App\Support\Sequence;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Opening and closing cashiers' shifts. The cash expected in the drawer is
 * the opening float plus every Cash in Hand movement the cashier made while
 * the shift was open: cash sales (after change), customer payments, refunds,
 * cash expenses or deposits, and voids they made. Card and bank payments go
 * straight to the bank, so they're shown but not counted.
 */
final class Shifts
{
    public function open(User $user, string $openingFloat): Shift
    {
        if (! is_numeric($openingFloat) || Decimal::isNegative($openingFloat)) {
            throw new InvalidArgumentException('Enter the cash in the drawer (0 or more).');
        }

        return DB::transaction(function () use ($user, $openingFloat) {
            // One open shift per cashier: lock their row while checking.
            User::query()->whereKey($user->id)->lockForUpdate()->first();
            if ($open = Shift::openFor($user)) {
                return $open;
            }

            $shift = Shift::create([
                'number' => Sequence::next('shift'),
                'user_id' => $user->id,
                'opened_at' => now(),
                'opening_float' => Decimal::round($openingFloat, 2),
            ]);

            Audit::record('shift.opened', "{$user->name} opened {$shift->title()} with ".money($shift->opening_float).' in the drawer', $shift);

            return $shift;
        });
    }

    /**
     * Everything the close screen shows.
     *
     * @return array{cash: list<array{label: string, amount: string}>, expected: string, sales_count: int, sales_total: string,
     *               by_method: list<array{label: string, amount: string}>, on_account: string, returns_count: int, returns_total: string,
     *               voided_count: int}
     */
    public function summary(Shift $shift): array
    {
        $until = $shift->closed_at ?? now();
        $cashAccount = Account::cashInHand();

        $movements = AccountTransaction::query()
            ->where('account_id', $cashAccount->id)
            ->where('user_id', $shift->user_id)
            ->whereBetween('created_at', [$shift->opened_at, $until])
            ->get();

        $cash = $movements->groupBy(fn (AccountTransaction $row) => $row->is_reversal ? 'void' : $row->type->value)
            ->map(fn ($rows, $key) => [
                'label' => $key === 'void' ? 'Voids (reversed)' : AccountTransactionType::from($key)->label(),
                'amount' => Decimal::round(Decimal::sum($rows->pluck('amount')), 2),
            ])->values()->all();

        $sales = Sale::query()->where('shift_id', $shift->id)->get();
        $active = $sales->reject->isVoided();

        $byMethod = SalePayment::query()->with('account')
            ->whereIn('sale_id', $active->pluck('id'))->get()
            ->groupBy(fn (SalePayment $payment) => $payment->label())
            ->map(fn ($rows, $label) => ['label' => $label, 'amount' => Decimal::round(Decimal::sum($rows->pluck('amount')), 2)])
            ->values()->all();

        $returns = SaleReturn::query()->where('shift_id', $shift->id)->notVoided()->get();

        return [
            'cash' => $cash,
            'expected' => Decimal::round(Decimal::add($shift->opening_float, Decimal::sum($movements->pluck('amount'))), 2),
            'sales_count' => $active->count(),
            'sales_total' => Decimal::round(Decimal::sum($active->pluck('total')), 2),
            'by_method' => $byMethod,
            'on_account' => Decimal::round(Decimal::sum($active->pluck('credit')), 2),
            'exchanged' => Decimal::round(Decimal::sum($active->pluck('exchange_credit')), 2),
            'returns_count' => $returns->count(),
            'returns_total' => Decimal::round(Decimal::sum($returns->pluck('total')), 2),
            'voided_count' => $sales->filter->isVoided()->count(),
        ];
    }

    public function close(Shift $shift, string $counted, ?string $note, User $closer): Shift
    {
        if (! is_numeric($counted) || Decimal::isNegative($counted)) {
            throw new InvalidArgumentException('Enter the cash counted in the drawer.');
        }

        return DB::transaction(function () use ($shift, $counted, $note, $closer) {
            $locked = Shift::query()->whereKey($shift->id)->lockForUpdate()->firstOrFail();
            if (! $locked->isOpen()) {
                throw new SaleRefused("{$locked->title()} is already closed.");
            }

            $expected = $this->summary($locked)['expected'];
            $counted = Decimal::round($counted, 2);
            $difference = Decimal::round(Decimal::sub($counted, $expected), 2);

            $locked->forceFill([
                'closed_at' => now(),
                'closed_by' => $closer->id,
                'expected_cash' => $expected,
                'counted_cash' => $counted,
                'difference' => $difference,
                'closing_note' => filled($note) ? mb_substr(trim($note), 0, 500) : null,
            ])->save();

            $result = match (Decimal::cmp($difference, 0)) {
                0 => 'cash matched',
                1 => money($difference).' over',
                default => money(Decimal::abs($difference)).' short',
            };
            Audit::record('shift.closed', "{$closer->name} closed {$locked->title()} ({$locked->user->name}): counted ".money($counted).', expected '.money($expected).", {$result}", $locked,
                ['expected' => $expected, 'counted' => $counted, 'difference' => $difference]);

            $shift->setRawAttributes($locked->getAttributes(), true);

            return $locked;
        });
    }
}
