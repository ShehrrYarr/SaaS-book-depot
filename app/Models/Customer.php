<?php

namespace App\Models;

use App\Enums\CustomerType;
use App\Enums\PriceLevel;
use App\Models\Concerns\BelongsToShop;
use App\Models\Concerns\HasPartyLedger;
use App\Models\Contracts\Party;
use App\Support\Decimal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A customer or a school (type). Each has a price level the POS applies, an
 * optional credit limit and a running account (balance = what they owe the
 * shop; negative = paid in advance). The balance is changed only through
 * App\Services\Money\PartyLedger.
 *
 * Every shop has one hidden Walk-in Customer for cash sales to people the
 * shop doesn't keep an account for.
 */
class Customer extends Model implements Party
{
    use BelongsToShop, HasPartyLedger;

    public const WALK_IN = 'Walk-in Customer';

    protected $fillable = [
        'shop_id', 'type', 'price_level', 'credit_limit', 'name', 'contact_person', 'phone', 'email', 'city', 'address',
        'notes', 'is_active', 'is_walk_in',
    ];

    protected $attributes = [
        'type' => 'individual', 'price_level' => 'retail', 'is_active' => true, 'is_walk_in' => false,
        'opening_balance' => 0, 'balance' => 0,
    ];

    protected function casts(): array
    {
        return [
            'type' => CustomerType::class,
            'price_level' => PriceLevel::class,
            'credit_limit' => 'decimal:2',
            'opening_balance' => 'decimal:2',
            'balance' => 'decimal:2',
            'is_active' => 'boolean',
            'is_walk_in' => 'boolean',
        ];
    }

    public function scopeSchools(Builder $query): void
    {
        $query->where('type', CustomerType::School->value);
    }

    /** Everyone except the hidden Walk-in Customer. */
    public function scopeListed(Builder $query): void
    {
        $query->where('is_walk_in', false);
    }

    public static function walkIn(): self
    {
        return static::query()->where('is_walk_in', true)->firstOrFail();
    }

    public function classSets(): HasMany
    {
        return $this->hasMany(ClassSet::class, 'school_id');
    }

    public function isSchool(): bool
    {
        return $this->type === CustomerType::School;
    }

    public function isSupplier(): bool
    {
        return false;
    }

    public function kindLabel(): string
    {
        return $this->isSchool() ? 'school' : 'customer';
    }

    public function showUrl(): string
    {
        return route('shop.customers.show', $this);
    }

    /** How much more they can owe before reaching their limit (null = no limit). */
    public function availableCredit(): ?string
    {
        return $this->credit_limit === null ? null : Decimal::sub($this->credit_limit, $this->balance);
    }

    public function isOverCreditLimit(string|int $extra = 0): bool
    {
        return $this->credit_limit !== null && Decimal::cmp(Decimal::add($this->balance, $extra), $this->credit_limit) > 0;
    }
}
