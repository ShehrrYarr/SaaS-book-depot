<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Cached stock balance of one variant at one location. Written by StockService only. */
class StockLevel extends Model
{
    use BelongsToShop;

    protected $fillable = ['shop_id', 'location_id', 'variant_id', 'quantity'];

    protected $attributes = ['quantity' => 0];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3'];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
