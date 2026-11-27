<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Goods a customer brought back (SR-), normally against their invoice. The
 * items go back into stock at what they cost when sold, and the value is
 * paid back, taken off the customer's account, or put towards an exchange:
 * total = refunded + credited + exchanged. Recorded by
 * App\Services\Sales\RecordSaleReturn; never edited, only voided.
 */
class SaleReturn extends Model
{
    use BelongsToShop, Voidable;

    protected $fillable = [
        'shop_id', 'number', 'client_uuid', 'sale_id', 'customer_id', 'shift_id', 'location_id', 'exchange_sale_id', 'return_date',
        'total', 'tax', 'refunded', 'credited', 'exchanged', 'items_count', 'note', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'return_date' => 'date',
            'total' => 'decimal:2',
            'tax' => 'decimal:2',
            'refunded' => 'decimal:2',
            'credited' => 'decimal:2',
            'exchanged' => 'decimal:2',
            'items_count' => 'integer',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function exchangeSale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, 'exchange_sale_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleReturnItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(SaleReturnRefund::class)->orderBy('id');
    }

    public function movements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'reference')->orderBy('id');
    }

    public function isVisibleTo(?User $user): bool
    {
        return $user !== null && ($user->can('sales.view-all') || ($user->id === $this->user_id && $user->can('pos.access')));
    }
}
