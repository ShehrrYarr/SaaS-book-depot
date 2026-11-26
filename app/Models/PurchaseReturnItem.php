<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A line of a purchase return. No shop scope of its own: reach it through its return. */
class PurchaseReturnItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'purchase_return_id', 'purchase_bill_item_id', 'variant_id', 'product_unit_id', 'unit_label', 'factor',
        'quantity', 'unit_cost', 'line_total', 'base_quantity', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'factor' => 'decimal:3',
            'quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'line_total' => 'decimal:2',
            'base_quantity' => 'decimal:3',
        ];
    }

    public function purchaseReturn(): BelongsTo
    {
        return $this->belongsTo(PurchaseReturn::class);
    }

    public function billItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseBillItem::class, 'purchase_bill_item_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }
}
