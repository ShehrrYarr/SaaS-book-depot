<?php

namespace App\Models;

use App\Support\Decimal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A line of a sale, in the unit sold (piece, dozen…). item_name keeps the
 * name as printed, even if the product is renamed later. No shop scope of
 * its own: reach it through its sale.
 */
class SaleItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'sale_id', 'variant_id', 'product_unit_id', 'class_set_id', 'sales_order_item_id', 'item_name', 'unit_label',
        'factor', 'quantity', 'unit_price', 'list_price', 'discount', 'line_total', 'discount_share', 'tax_rate',
        'tax_amount', 'net_amount', 'base_quantity', 'unit_cost', 'returned_quantity', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'factor' => 'decimal:3',
            'quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'list_price' => 'decimal:2',
            'discount' => 'decimal:2',
            'line_total' => 'decimal:2',
            'discount_share' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'base_quantity' => 'decimal:3',
            'unit_cost' => 'decimal:4',
            'returned_quantity' => 'decimal:3',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function productUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class);
    }

    public function classSet(): BelongsTo
    {
        return $this->belongsTo(ClassSet::class);
    }

    public function returnItems(): HasMany
    {
        return $this->hasMany(SaleReturnItem::class);
    }

    /** What the customer paid for the line in all: after every discount, tax included. */
    public function paidAmount(): string
    {
        return Decimal::add($this->net_amount, $this->tax_amount);
    }

    /** Base units of this line not yet returned. */
    public function returnableQuantity(): string
    {
        return Decimal::sub($this->base_quantity, $this->returned_quantity);
    }

    /** What one unit as sold (one dozen…) paid in the end, for showing on a return. */
    public function paidUnitPrice(): string
    {
        return Decimal::isPositive($this->quantity) ? Decimal::round(Decimal::div($this->paidAmount(), $this->quantity), 2) : '0';
    }

    public function isPriceChanged(): bool
    {
        return Decimal::cmp($this->unit_price, $this->list_price) !== 0;
    }
}
