<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PriceLevel;
use App\Models\Concerns\BelongsToShop;
use App\Support\Decimal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * A school's (or customer's) order (SO-) at agreed prices, delivered in
 * parts: each delivery is a sale for what went out. Advances paid against it
 * are payments that mention it (payments.document). Saved by
 * App\Services\Orders\SaveSalesOrder, delivered by DeliverOrder.
 */
class SalesOrder extends Model
{
    use BelongsToShop;

    protected $fillable = [
        'shop_id', 'number', 'customer_id', 'quotation_id', 'order_date', 'delivery_date', 'price_level', 'tax_rate',
        'tax_inclusive', 'subtotal', 'discount', 'tax', 'total', 'items_count', 'status', 'note', 'user_id',
        'cancelled_at', 'cancelled_by', 'cancel_reason',
    ];

    protected $attributes = ['status' => 'open'];

    protected function casts(): array
    {
        return [
            'order_date' => 'date',
            'delivery_date' => 'date',
            'cancelled_at' => 'datetime',
            'price_level' => PriceLevel::class,
            'status' => OrderStatus::class,
            'tax_rate' => 'decimal:2',
            'tax_inclusive' => 'boolean',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
            'items_count' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesOrderItem::class)->orderBy('sort_order')->orderBy('id');
    }

    /** Deliveries: one sale each. */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class)->orderBy('id');
    }

    /** Advances and other payments that mention the order. */
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'document')->orderBy('id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function isClosed(): bool
    {
        return $this->status->isClosed();
    }

    public function canDeliver(): bool
    {
        return ! $this->isClosed() && $this->items->contains(fn (SalesOrderItem $item) => Decimal::isPositive($item->remainingQuantity()));
    }

    /** Open, partly delivered or delivered, from the items (a cancelled order stays cancelled). */
    public function refreshStatus(): void
    {
        if ($this->status === OrderStatus::Cancelled) {
            return;
        }

        $items = $this->items()->get();
        $delivered = $items->contains(fn (SalesOrderItem $item) => Decimal::isPositive($item->delivered_quantity));
        $remaining = $items->contains(fn (SalesOrderItem $item) => Decimal::isPositive($item->remainingQuantity()));

        $this->status = match (true) {
            ! $remaining && $items->isNotEmpty() => OrderStatus::Completed,
            $delivered => OrderStatus::Partial,
            default => OrderStatus::Open,
        };
        $this->save();
    }
}
