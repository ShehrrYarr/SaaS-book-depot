<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A unit of measure: a base unit stock is counted in (Piece, Sheet) or a
 * pack it's sold in (Dozen, Box, Ream). The default factor pre-fills the
 * pack size, e.g. Dozen = 12.
 */
class Unit extends Model
{
    use BelongsToShop;

    protected $fillable = ['shop_id', 'name', 'short_name', 'default_factor', 'sort_order'];

    protected function casts(): array
    {
        return ['default_factor' => 'decimal:3', 'sort_order' => 'integer'];
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }

    public function isInUse(): bool
    {
        return Product::query()->where('base_unit_id', $this->id)->exists()
            || ProductUnit::query()->where('unit_id', $this->id)->exists();
    }
}
