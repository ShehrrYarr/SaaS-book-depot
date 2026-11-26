<?php

namespace App\Services\Money;

use App\Enums\PartyEntryType;
use App\Models\Contracts\Party;
use App\Models\PartyLedgerEntry;
use App\Support\Decimal;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The only way a customer's, school's or supplier's balance changes. Each
 * posting locks the party row, adjusts its cached balance and appends one
 * row to its account. + raises what they owe (customer) or what the shop
 * owes (supplier); − lowers it.
 */
final class PartyLedger
{
    public function post(
        Party&Model $party,
        string $amount,
        PartyEntryType $type,
        CarbonInterface $date,
        ?Model $reference = null,
        ?string $description = null,
        bool $reversal = false,
    ): ?PartyLedgerEntry {
        $amount = Decimal::round($amount, 2);

        if (Decimal::isZero($amount)) {
            return null;
        }

        return DB::transaction(function () use ($party, $amount, $type, $date, $reference, $description, $reversal) {
            $locked = $party->newQuery()->whereKey($party->getKey())->lockForUpdate()->firstOrFail();
            $locked->balance = Decimal::round(Decimal::add($locked->balance, $amount), 2);
            $locked->save();

            $party->balance = $locked->balance;
            $party->syncOriginalAttribute('balance');

            return PartyLedgerEntry::create([
                'party_type' => $party->getMorphClass(),
                'party_id' => $party->getKey(),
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

    public function balanceFromLedger(Party&Model $party): string
    {
        return Decimal::round((string) $party->ledgerEntries()->sum('amount'), 2);
    }
}
