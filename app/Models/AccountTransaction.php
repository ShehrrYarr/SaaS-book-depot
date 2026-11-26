<?php

namespace App\Models;

use App\Enums\AccountTransactionType;
use App\Models\Concerns\AppendOnly;
use App\Models\Concerns\BelongsToShop;
use App\Support\Decimal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** One row of a money account's ledger: + money in, − money out. Append-only. */
class AccountTransaction extends Model
{
    use AppendOnly, BelongsToShop;

    public const UPDATED_AT = null;

    protected $fillable = [
        'shop_id', 'account_id', 'entry_date', 'type', 'amount', 'reference_type', 'reference_id',
        'description', 'is_reversal', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'type' => AccountTransactionType::class,
            'amount' => 'decimal:2',
            'is_reversal' => 'boolean',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    public function isIncoming(): bool
    {
        return Decimal::isPositive($this->amount);
    }
}
