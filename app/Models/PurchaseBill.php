<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Stock bought from a supplier. Saving one adds its items to stock (at their
 * landed cost), adds its total to the supplier's account and, if something
 * was paid at once, records that payment. Created by
 * App\Services\Purchasing\RecordPurchaseBill; never edited, only voided.
 */
class PurchaseBill extends Model
{
    use BelongsToShop, Voidable;

    protected $fillable = [
        'shop_id', 'number', 'supplier_id', 'location_id', 'supplier_invoice_no', 'bill_date', 'subtotal', 'discount',
        'other_charges', 'total', 'items_count', 'note', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'bill_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'other_charges' => 'decimal:2',
            'total' => 'decimal:2',
            'items_count' => 'integer',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseBillItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Payments that mention this bill: the one made with it, and any made later against it. */
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'document')->orderBy('id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(PurchaseReturn::class)->orderBy('id');
    }

    public function movements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'reference')->orderBy('id');
    }
}
