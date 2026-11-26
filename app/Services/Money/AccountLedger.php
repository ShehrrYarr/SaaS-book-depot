<?php

namespace App\Services\Money;

use App\Enums\AccountTransactionType;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Support\Decimal;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The only way money moves in or out of a shop's accounts (Cash in Hand and
 * banks). Each posting locks the account row, adjusts its cached balance
 * and appends one ledger row.
 *
 * Lock order across the app: stock (variants) → parties → accounts, so two
 * documents saved at once can't deadlock.
 */
final class AccountLedger
{
    /** @param  string  $amount  + money in, − money out */
    public function post(
        Account|int $account,
        string $amount,
        AccountTransactionType $type,
        CarbonInterface $date,
        ?Model $reference = null,
        ?string $description = null,
        bool $reversal = false,
    ): ?AccountTransaction {
        $amount = Decimal::round($amount, 2);

        if (Decimal::isZero($amount)) {
            return null;
        }

        return DB::transaction(function () use ($account, $amount, $type, $date, $reference, $description, $reversal) {
            $locked = Account::query()->whereKey($account instanceof Account ? $account->id : $account)->lockForUpdate()->firstOrFail();
            $locked->balance = Decimal::round(Decimal::add($locked->balance, $amount), 2);
            $locked->save();

            if ($account instanceof Account) {
                $account->balance = $locked->balance;
                $account->syncOriginalAttribute('balance');
            }

            return AccountTransaction::create([
                'account_id' => $locked->id,
                'entry_date' => $date->toDateString(),
                'type' => $type,
                'amount' => $amount,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'description' => $description !== null ? Str::limit($description, 157) : null,
                'is_reversal' => $reversal,
                'user_id' => Auth::guard('web')->id(),
            ]);
        });
    }

    /** The balance worked out from the ledger itself (the cached balance should always match). */
    public function balanceFromLedger(Account $account): string
    {
        return Decimal::round((string) $account->transactions()->sum('amount'), 2);
    }
}
