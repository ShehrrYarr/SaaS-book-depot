<?php

namespace App\Services\Money;

use App\Enums\AccountTransactionType;
use App\Enums\PartyEntryType;
use App\Models\Account;
use App\Models\Contracts\Party;
use App\Support\Decimal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Sets the balance an account, customer or supplier started with when the
 * shop began using the system. Changing it later posts the difference as a
 * correction, so the ledger stays append-only.
 */
final class OpeningBalance
{
    public function __construct(
        private readonly AccountLedger $accounts,
        private readonly PartyLedger $parties,
    ) {}

    public function set(Account|(Party&Model) $owner, string|int|null $opening): void
    {
        $opening = Decimal::round($opening ?? '0', 2);
        $previous = $owner->opening_balance ?? '0';
        $difference = Decimal::sub($opening, $previous);

        if (Decimal::isZero($difference)) {
            return;
        }

        DB::transaction(function () use ($owner, $opening, $previous, $difference) {
            $description = Decimal::isZero($previous) ? 'Opening balance' : 'Opening balance changed to '.money($opening);

            if ($owner instanceof Account) {
                $this->accounts->post($owner, $difference, AccountTransactionType::Opening, today(), $owner, $description);
            } else {
                $this->parties->post($owner, $difference, PartyEntryType::Opening, today(), $owner, $description);
            }

            $owner->newQuery()->whereKey($owner->getKey())->update(['opening_balance' => $opening]);
            $owner->opening_balance = $opening;
            $owner->syncOriginalAttribute('opening_balance');
        });
    }
}
