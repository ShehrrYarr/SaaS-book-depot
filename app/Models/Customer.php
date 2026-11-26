<?php

namespace App\Models;

use App\Enums\CustomerType;
use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A customer or a school (type). Phase 2 uses schools for class sets;
 * Phase 3 adds price levels, credit limits, opening balances and ledgers.
 */
class Customer extends Model
{
    use BelongsToShop;

    protected $fillable = ['shop_id', 'type', 'name', 'contact_person', 'phone', 'email', 'city', 'address', 'notes', 'is_active'];

    protected $attributes = ['type' => 'individual', 'is_active' => true];

    protected function casts(): array
    {
        return ['type' => CustomerType::class, 'is_active' => 'boolean'];
    }

    public function scopeSchools(Builder $query): void
    {
        $query->where('type', CustomerType::School->value);
    }

    public function classSets(): HasMany
    {
        return $this->hasMany(ClassSet::class, 'school_id');
    }
}
