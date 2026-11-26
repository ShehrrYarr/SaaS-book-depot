<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Money moved between two of the shop's accounts, e.g. cash deposited in the bank. */
class Transfer extends Model
{
    use BelongsToShop, Voidable;

    protected $fillable = ['shop_id', 'number', 'from_account_id', 'to_account_id', 'transfer_date', 'amount', 'note', 'user_id'];

    protected function casts(): array
    {
        return ['transfer_date' => 'date', 'amount' => 'decimal:2'];
    }

    public function fromAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'from_account_id');
    }

    public function toAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'to_account_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** "Deposit", "Withdrawal" or "Transfer", from the kinds of account involved. */
    public function kind(): string
    {
        return match (true) {
            $this->fromAccount->isCash() && ! $this->toAccount->isCash() => 'Cash deposit',
            ! $this->fromAccount->isCash() && $this->toAccount->isCash() => 'Cash withdrawal',
            default => 'Transfer',
        };
    }
}
