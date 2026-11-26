<?php

namespace App\Models;

use App\Enums\PartyEntryType;
use App\Models\Concerns\AppendOnly;
use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * One row of a customer's or supplier's account. + raises the balance (a
 * sale to a customer, a bill from a supplier), − lowers it (a payment, a
 * return). Append-only; written by App\Services\Money\PartyLedger.
 */
class PartyLedgerEntry extends Model
{
    use AppendOnly, BelongsToShop;

    public const UPDATED_AT = null;

    protected $fillable = [
        'shop_id', 'party_type', 'party_id', 'entry_date', 'type', 'amount', 'reference_type', 'reference_id',
        'description', 'is_reversal', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'type' => PartyEntryType::class,
            'amount' => 'decimal:2',
            'is_reversal' => 'boolean',
        ];
    }

    public function party(): MorphTo
    {
        return $this->morphTo();
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
