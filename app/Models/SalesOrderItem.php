<?php

namespace App\Models;

use App\Support\Decimal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A line of a sales order, in the unit ordered. Reach it through its order. */
class SalesOrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'sales_order_id', 'variant_id', 'product_unit_id', 'item_name', 'unit_label', 'factor', 'quantity',
        'delivered_quantity', 'unit_price', 'discount_percent', 'discount', 'tax_rate', 'line_total', 'tax_amount', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'factor' => 'decimal:3',
            'quantity' => 'decimal:3',
            'delivered_quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'discount_percent' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'line_total' => 'decimal:2',
            'tax_amount' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'sales_order_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function productUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class);
    }

    /** Still to deliver, in the unit ordered. */
    public function remainingQuantity(): string
    {
        $remaining = Decimal::sub($this->quantity, $this->delivered_quantity);

        return Decimal::isNegative($remaining) ? '0' : $remaining;
    }
}
