<?php

namespace Tests\Concerns;

use App\Models\Account;
use App\Models\ProductVariant;
use App\Models\Shop;
use App\Models\User;
use App\Services\Money\SaveAccount;
use App\Services\Sales\Authority;
use App\Services\Sales\Checkout;
use App\Services\Sales\Shifts;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Support\Str;

/** A shop ready to sell: two items in stock, a bank with a card machine, and helpers to build till carts. */
trait SellsAtTheTill
{
    protected Shop $shop;

    protected ProductVariant $register;

    protected ProductVariant $reader;

    protected Account $cash;

    protected Account $bank;

    protected function setUpTill(): void
    {
        $this->shop = $this->createShop();
        $this->register = $this->product($this->shop, [
            'name' => 'Register 200 pages',
            'variants' => [['retail_price' => '180', 'wholesale_price' => '160', 'school_price' => '150', 'cost_price' => '120', 'opening_stock' => '50']],
            'packs' => [['unit_id' => $this->unitId($this->shop, 'Dozen'), 'factor' => '12', 'retail_price' => '2000', 'school_price' => '1700']],
        ])->variants->first();
        $this->reader = $this->product($this->shop, [
            'name' => 'English Reader 5',
            'variants' => [['retail_price' => '950', 'school_price' => '850', 'cost_price' => '700', 'opening_stock' => '20']],
        ])->variants->first();

        CurrentShop::set($this->shop);
        $this->cash = Account::cashInHand();
        $this->bank = app(SaveAccount::class)->handle(null, ['name' => 'Meezan Bank', 'type' => 'bank', 'card_machine' => 'Meezan POS', 'opening_balance' => '0']);
    }

    protected function base(ProductVariant $variant): int
    {
        return $variant->units()->where('is_base', true)->value('id');
    }

    protected function line(ProductVariant $variant, string $quantity, ?string $price = null, string $discount = '0', ?int $unitId = null): array
    {
        $unitId ??= $this->base($variant);
        $unit = $variant->units()->findOrFail($unitId);

        return ['unit_id' => $unitId, 'quantity' => $quantity, 'unit_price' => $price ?? (string) $unit->retail_price, 'list_price' => null, 'discount' => $discount];
    }

    protected function cart(array $lines, array $payments = [], array $extra = []): array
    {
        return array_merge([
            'uuid' => (string) Str::uuid(),
            'customer_id' => null,
            'lines' => $lines,
            'discount' => '0',
            'tax_rate' => null,
            'returns' => [],
            'return_sale_id' => null,
            'payments' => $payments,
            'credit' => '0',
            'note' => '',
        ], $extra);
    }

    protected function cash(string $amount): array
    {
        return ['option' => "{$this->cash->id}:cash", 'amount' => $amount];
    }

    protected function card(string $amount): array
    {
        return ['option' => "{$this->bank->id}:card", 'amount' => $amount];
    }

    /** Checks a cart out as $user (default: the Shop Admin), opening a shift for them if needed. */
    protected function checkout(array $cart, ?User $user = null, array $approvers = []): array
    {
        $user ??= $this->shop->primaryAdmin();
        $this->actingAs($user, 'web');
        $shift = app(Shifts::class)->open($user, '0');

        return app(Checkout::class)->handle($cart, new Authority($user, $approvers), $shift);
    }
}
