<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use App\Models\Concerns\HasPartyLedger;
use App\Models\Contracts\Party;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A publisher, distributor or wholesaler the shop buys from. The balance is
 * what the shop owes them (negative = paid in advance), changed only through
 * App\Services\Money\PartyLedger.
 */
class Supplier extends Model implements Party
{
    use BelongsToShop, HasPartyLedger;

    protected $fillable = ['shop_id', 'name', 'contact_person', 'phone', 'email', 'city', 'address', 'ntn', 'notes', 'is_active'];

    protected $attributes = ['is_active' => true, 'opening_balance' => 0, 'balance' => 0];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'balance' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function bills(): HasMany
    {
        return $this->hasMany(PurchaseBill::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(PurchaseReturn::class);
    }

    public function isSupplier(): bool
    {
        return true;
    }

    public function kindLabel(): string
    {
        return 'supplier';
    }

    public function showUrl(): string
    {
        return route('shop.suppliers.show', $this);
    }
}
