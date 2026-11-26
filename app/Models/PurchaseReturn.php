<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Stock sent back to a supplier (damaged copies, unsold books at season's
 * end). Lowers stock and what the shop owes the supplier; a refund received
 * at once is recorded as a payment from them. Created by
 * App\Services\Purchasing\RecordPurchaseReturn.
 */
class PurchaseReturn extends Model
{
    use BelongsToShop, Voidable;

    protected $fillable = [
        'shop_id', 'number', 'supplier_id', 'purchase_bill_id', 'location_id', 'return_date', 'total', 'items_count',
        'note', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'return_date' => 'date',
            'total' => 'decimal:2',
            'items_count' => 'integer',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(PurchaseBill::class, 'purchase_bill_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseReturnItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function movements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'reference')->orderBy('id');
    }

    /** The refund received with this return, if any. */
    public function refund(): MorphOne
    {
        return $this->morphOne(Payment::class, 'document');
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'document')->orderBy('id');
    }
}
