<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A line of a customer return, in the unit it was sold in. Reach it through its return. */
class SaleReturnItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'sale_return_id', 'sale_item_id', 'variant_id', 'product_unit_id', 'item_name', 'unit_label', 'factor',
        'quantity', 'unit_price', 'line_total', 'tax_amount', 'net_amount', 'base_quantity', 'unit_cost', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'factor' => 'decimal:3',
            'quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'base_quantity' => 'decimal:3',
            'unit_cost' => 'decimal:4',
        ];
    }

    public function saleReturn(): BelongsTo
    {
        return $this->belongsTo(SaleReturn::class);
    }

    public function saleItem(): BelongsTo
    {
        return $this->belongsTo(SaleItem::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }
}
