<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A cart put on hold at the till (the customer went to fetch something).
 * Any till in the shop can resume it; resuming removes it from the list.
 * The cart is stored as the till sent it and re-checked at checkout.
 */
class HeldSale extends Model
{
    use BelongsToShop;

    protected $fillable = ['shop_id', 'user_id', 'customer_id', 'label', 'cart', 'items_count', 'total'];

    protected function casts(): array
    {
        return ['cart' => 'array', 'total' => 'decimal:2', 'items_count' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
