<?php

namespace App\Models\Concerns;

use App\Enums\PartyEntryType;
use App\Models\PartyLedgerEntry;
use App\Models\Payment;
use App\Support\Decimal;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Shared by customers and suppliers (see App\Models\Contracts\Party). */
trait HasPartyLedger
{
    public function ledgerEntries(): MorphMany
    {
        return $this->morphMany(PartyLedgerEntry::class, 'party');
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'party');
    }

    public function settlementDirection(): string
    {
        return $this->isSupplier() ? Payment::OUT : Payment::IN;
    }

    public function hasAdvance(): bool
    {
        return Decimal::isNegative($this->balance);
    }

    /** Anything on the account besides its opening balance. */
    public function hasHistory(): bool
    {
        return $this->ledgerEntries()->where('type', '!=', PartyEntryType::Opening->value)->exists();
    }
}
