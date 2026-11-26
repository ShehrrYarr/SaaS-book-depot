<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A publisher (Oxford, Paramount, the textbook board…) or a stationery brand. */
class Brand extends Model
{
    use BelongsToShop;

    protected $fillable = ['shop_id', 'name'];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** Finds a brand by name (case-insensitive), creating it if needed. Null for a blank name. */
    public static function findOrCreateByName(?string $name): ?self
    {
        $name = trim(preg_replace('/\s+/u', ' ', (string) $name));

        if ($name === '') {
            return null;
        }

        return self::query()->where('name', $name)->first() ?? self::create(['name' => $name]);
    }
}
