<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Money paid back for a return through one account. Reach it through its return. */
class SaleReturnRefund extends Model
{
    public $timestamps = false;

    protected $fillable = ['sale_return_id', 'account_id', 'method', 'amount', 'reference_no'];

    protected function casts(): array
    {
        return ['method' => PaymentMethod::class, 'amount' => 'decimal:2'];
    }

    public function saleReturn(): BelongsTo
    {
        return $this->belongsTo(SaleReturn::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function label(): string
    {
        return $this->method->label().($this->account && ! $this->account->isCash() ? ' · '.$this->account->name : '');
    }
}
