<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\BelongsToShop;
use App\Models\Concerns\Voidable;
use App\Support\Decimal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Money received from or paid to a customer, school or supplier. Usually a
 * customer paying their account (in) or the shop paying a supplier (out);
 * the other way round is a refund. Recorded by App\Services\Money\RecordPayment.
 */
class Payment extends Model
{
    use BelongsToShop, Voidable;

    public const IN = 'in';

    public const OUT = 'out';

    protected $fillable = [
        'shop_id', 'number', 'direction', 'party_type', 'party_id', 'account_id', 'method', 'payment_date', 'amount',
        'discount', 'reference_no', 'note', 'document_type', 'document_id', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class,
            'payment_date' => 'date',
            'amount' => 'decimal:2',
            'discount' => 'decimal:2',
        ];
    }

    /** @return MorphTo<Customer|Supplier, $this> */
    public function party(): MorphTo
    {
        return $this->morphTo();
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** The bill or return the payment was made with or against, if any. */
    public function document(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isIncoming(): bool
    {
        return $this->direction === self::IN;
    }

    public function isSupplierPayment(): bool
    {
        return $this->party_type === 'supplier';
    }

    /** A refund goes the other way from usual: money back to a customer, or back from a supplier. */
    public function isRefund(): bool
    {
        return $this->isSupplierPayment() ? $this->isIncoming() : ! $this->isIncoming();
    }

    public function title(): string
    {
        return match (true) {
            $this->isSupplierPayment() && ! $this->isRefund() => 'Payment to supplier',
            $this->isSupplierPayment() => 'Refund from supplier',
            ! $this->isRefund() => 'Payment received',
            default => 'Refund to customer',
        };
    }

    /** How much the party's balance went down (or up, for refunds) in all. */
    public function settledAmount(): string
    {
        return Decimal::add($this->amount, $this->discount);
    }
}
