<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A class or grade (Nursery, Class 5, 1st Year…). Shown as "Class" in the interface. */
class Grade extends Model
{
    use BelongsToShop;

    protected $fillable = ['shop_id', 'name', 'sort_order'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }

    public function isInUse(): bool
    {
        return Product::query()->where('grade_id', $this->id)->exists()
            || ClassSet::query()->where('grade_id', $this->id)->exists();
    }
}
