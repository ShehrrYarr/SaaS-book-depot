<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One item of a class set, in base units. Optional items start unticked at the till. */
class ClassSetItem extends Model
{
    use BelongsToShop;

    protected $fillable = ['shop_id', 'class_set_id', 'variant_id', 'quantity', 'is_optional', 'sort_order'];

    protected $attributes = ['quantity' => 1, 'is_optional' => false, 'sort_order' => 0];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'is_optional' => 'boolean', 'sort_order' => 'integer'];
    }

    public function classSet(): BelongsTo
    {
        return $this->belongsTo(ClassSet::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }
}
