<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Money taken for a sale through one account and method (a sale can be split). Reach it through its sale. */
class SalePayment extends Model
{
    public $timestamps = false;

    protected $fillable = ['sale_id', 'account_id', 'method', 'amount', 'reference_no'];

    protected function casts(): array
    {
        return ['method' => PaymentMethod::class, 'amount' => 'decimal:2'];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** "Cash", "Card · Meezan POS", "Bank transfer · Meezan Bank" */
    public function label(): string
    {
        return match ($this->method) {
            PaymentMethod::Cash => 'Cash',
            PaymentMethod::Card => 'Card'.($this->account?->card_machine ? ' · '.$this->account->card_machine : ''),
            PaymentMethod::Bank => 'Bank transfer · '.$this->account?->name,
        };
    }
}
