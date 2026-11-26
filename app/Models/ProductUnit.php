<?php

namespace App\Models;

use App\Enums\PriceLevel;
use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Something you can sell and scan: a variant's base unit (factor 1) or a
 * pack of it (Dozen = 12 base units). Each has its own barcode and prices;
 * blank Wholesale/School prices fall back to Retail.
 */
class ProductUnit extends Model
{
    use BelongsToShop;

    protected $fillable = [
        'shop_id', 'product_id', 'variant_id', 'unit_id', 'factor', 'is_base', 'barcode',
        'retail_price', 'wholesale_price', 'school_price',
    ];

    protected $attributes = ['factor' => 1, 'is_base' => false];

    protected function casts(): array
    {
        return [
            'factor' => 'decimal:3',
            'is_base' => 'boolean',
            'retail_price' => 'decimal:2',
            'wholesale_price' => 'decimal:2',
            'school_price' => 'decimal:2',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function priceFor(PriceLevel $level): string
    {
        return $this->{$level->column()} ?? $this->retail_price;
    }

    /** "Dozen (12)" for packs, "Piece" for the base unit. */
    public function label(): string
    {
        return $this->is_base ? $this->unit->name : $this->unit->name.' ('.qty($this->factor).')';
    }
}
