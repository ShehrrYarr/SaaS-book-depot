<?php

namespace App\Models;

use App\Enums\AccountType;
use App\Enums\PaymentMethod;
use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Where money is kept: Cash in Hand (one per shop, can't be deleted) or a
 * bank account. The balance caches the sum of the account's ledger and is
 * changed only by App\Services\Money\AccountLedger.
 */
class Account extends Model
{
    use BelongsToShop;

    public const CASH_IN_HAND = 'Cash in Hand';

    protected $fillable = [
        'shop_id', 'type', 'name', 'bank_name', 'account_title', 'account_number', 'card_machine',
        'opening_balance', 'is_system', 'is_active', 'sort_order', 'notes',
    ];

    protected $attributes = ['is_active' => true, 'is_system' => false, 'opening_balance' => 0, 'balance' => 0];

    protected function casts(): array
    {
        return [
            'type' => AccountType::class,
            'opening_balance' => 'decimal:2',
            'balance' => 'decimal:2',
            'is_system' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(AccountTransaction::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** Cash first, then banks in the shop's order. */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderByRaw("CASE WHEN type = 'cash' THEN 0 ELSE 1 END")->orderBy('sort_order')->orderBy('name');
    }

    public static function cashInHand(): self
    {
        return static::query()->where('type', AccountType::Cash)->where('is_system', true)->firstOrFail();
    }

    public function isCash(): bool
    {
        return $this->type === AccountType::Cash;
    }

    /** "Meezan Bank · ••••4521" */
    public function details(): string
    {
        $number = $this->account_number ? preg_replace('/\s+/', '', $this->account_number) : null;

        return collect([$this->bank_name, $number ? '••••'.substr($number, -4) : null])->filter()->implode(' · ');
    }

    /** The ways money moves through this account. @return list<PaymentMethod> */
    public function methods(): array
    {
        if ($this->isCash()) {
            return [PaymentMethod::Cash];
        }

        return $this->card_machine ? [PaymentMethod::Bank, PaymentMethod::Card] : [PaymentMethod::Bank];
    }

    /**
     * Choices for a "paid from / received in" select across the active
     * accounts: "Cash in Hand", "Meezan Bank (bank transfer)",
     * "Card · Meezan machine". The POS uses the same list.
     *
     * @return Collection<int, array{key: string, label: string, account_id: int, method: PaymentMethod}>
     */
    public static function paymentOptions(): Collection
    {
        return static::query()->active()->ordered()->get()
            ->flatMap(fn (self $account) => collect($account->methods())->map(fn (PaymentMethod $method) => [
                'key' => "{$account->id}:{$method->value}",
                'label' => match ($method) {
                    PaymentMethod::Cash => $account->name,
                    PaymentMethod::Bank => "{$account->name} (bank transfer)",
                    PaymentMethod::Card => "Card · {$account->card_machine}",
                },
                'account_id' => $account->id,
                'method' => $method,
            ]))
            ->values();
    }
}
