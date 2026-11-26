<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Model;

/** A stock location. Every shop has one default "Main" location until branches are switched on. */
class Location extends Model
{
    use BelongsToShop;

    protected $fillable = ['shop_id', 'name', 'is_default', 'address'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }
}
