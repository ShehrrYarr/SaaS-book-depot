<?php

namespace App\Models;

use App\Support\Decimal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A line of a purchase bill, in the unit bought (piece, dozen, carton…).
 * No shop scope of its own: reach it through its bill.
 */
class PurchaseBillItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'purchase_bill_id', 'variant_id', 'product_unit_id', 'unit_label', 'factor', 'quantity', 'unit_cost',
        'discount_percent', 'line_total', 'base_quantity', 'landed_cost', 'returned_quantity', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'factor' => 'decimal:3',
            'quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'discount_percent' => 'decimal:2',
            'line_total' => 'decimal:2',
            'base_quantity' => 'decimal:3',
            'landed_cost' => 'decimal:4',
            'returned_quantity' => 'decimal:3',
        ];
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(PurchaseBill::class, 'purchase_bill_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function productUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class);
    }

    /** Base units of this line not yet returned to the supplier. */
    public function returnableQuantity(): string
    {
        return Decimal::sub($this->base_quantity, $this->returned_quantity);
    }

    /** Landed cost of one unit as bought (one dozen, one carton…). */
    public function landedUnitCost(): string
    {
        return Decimal::round(Decimal::mul($this->landed_cost, $this->factor), 2);
    }
}
