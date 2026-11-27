<?php

namespace App\Models;

use App\Enums\PriceLevel;
use App\Models\Concerns\BelongsToShop;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\URL;

/**
 * A sale (invoice, INV-): stock out, the money taken into accounts, and any
 * part left unpaid on the customer's account. total = paid + exchange_credit
 * + credit. Recorded by App\Services\Sales\RecordSale (the till, or a delivery
 * against a sales order); never edited, only voided or returned.
 */
class Sale extends Model
{
    use BelongsToShop, Voidable;

    protected $fillable = [
        'shop_id', 'number', 'client_uuid', 'shift_id', 'customer_id', 'location_id', 'sales_order_id', 'price_level',
        'sale_date', 'subtotal', 'discount', 'tax_rate', 'tax_inclusive', 'tax', 'total', 'paid', 'exchange_credit',
        'credit', 'tendered', 'change_due', 'items_count', 'note', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'price_level' => PriceLevel::class,
            'sale_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_inclusive' => 'boolean',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
            'paid' => 'decimal:2',
            'exchange_credit' => 'decimal:2',
            'credit' => 'decimal:2',
            'tendered' => 'decimal:2',
            'change_due' => 'decimal:2',
            'items_count' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SalePayment::class)->orderBy('id');
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Returns made against this sale. */
    public function returns(): HasMany
    {
        return $this->hasMany(SaleReturn::class)->orderBy('id');
    }

    /** The goods brought back when this sale was an exchange. */
    public function exchangeReturn(): HasOne
    {
        return $this->hasOne(SaleReturn::class, 'exchange_sale_id');
    }

    public function movements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'reference')->orderBy('id');
    }

    public function isOnCredit(): bool
    {
        return $this->credit > 0;
    }

    /** Staff see their own sales; others need "see every cashier's sales" (or orders, for deliveries). */
    public function isVisibleTo(?User $user): bool
    {
        return $user !== null && ($user->can('sales.view-all')
            || ($user->id === $this->user_id && $user->can('pos.access'))
            || ($this->sales_order_id !== null && $user->can('orders.manage')));
    }

    /** A link anyone can open to see the invoice (sent by WhatsApp). The signature stops guessing other invoices. */
    public function publicUrl(): string
    {
        return URL::signedRoute('shop.public.invoice', ['shop' => $this->shop, 'sale' => $this->id]);
    }
}
