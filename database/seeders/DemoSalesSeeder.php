<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Models\Account;
use App\Models\Customer;
use App\Models\ProductUnit;
use App\Models\Quotation;
use App\Models\Shop;
use App\Models\User;
use App\Services\Money\RecordPayment;
use App\Services\Orders\DeliverOrder;
use App\Services\Orders\SaveQuotation;
use App\Services\Orders\SaveSalesOrder;
use App\Services\Sales\Authority;
use App\Services\Sales\Checkout;
use App\Services\Sales\Shifts;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Selling for a demo shop that already has the demo catalog and accounts:
 * one closed cashier's shift (cash sales, a card split, a credit sale and a
 * return, Rs. 20 short at the count), the owner's approval PIN, an open
 * quotation, and a school order with an advance and one delivery, all
 * dated today (DemoHistorySeeder adds the months before). Skips a shop
 * that already has a quotation.
 */
class DemoSalesSeeder
{
    /** The demo owner's approval PIN (docs/LOCAL_SETUP.md). */
    public const OWNER_PIN = '1234';

    public function seed(Shop $shop): void
    {
        CurrentShop::runAs($shop, function () use ($shop) {
            if (Quotation::query()->exists()) {
                return;
            }

            $owner = $shop->primaryAdmin();
            $owner->forceFill(['pin' => self::OWNER_PIN])->save();
            $cashier = User::query()->ofShop($shop)->where('email', 'like', 'cashier@%')->first() ?? $owner;

            $unit = fn (string $product, ?string $option = null, bool $base = true) => ProductUnit::query()->where('is_base', $base)
                ->whereHas('variant', fn ($v) => $v->when($option, fn ($q) => $q->where('option1', $option))
                    ->whereHas('product', fn ($p) => $p->where('name', $product)))->value('id');
            $line = fn (?int $unitId, string $quantity, string $price) => ['unit_id' => $unitId, 'quantity' => $quantity, 'unit_price' => $price, 'discount' => '0'];
            $cash = Account::cashInHand();
            $bank = Account::query()->where('name', 'Meezan Bank')->firstOrFail();
            $cart = fn (array $lines, array $payments, array $extra = []) => array_merge([
                'uuid' => (string) Str::uuid(), 'lines' => $lines, 'payments' => $payments, 'discount' => '0', 'credit' => '0', 'returns' => [],
            ], $extra);

            // The cashier's shift.
            Auth::guard('web')->setUser($cashier);
            $shifts = app(Shifts::class);
            $shift = $shifts->open($cashier, '2000');
            $checkout = app(Checkout::class);
            $as = new Authority($cashier);

            // 1. Two pens and a book covered: Rs. 100, paid with a 200 note.
            $first = $checkout->handle($cart([
                $line($unit('Roshan ball pen', 'Blue'), '2', '30'),
                $line($unit('Book covering (per book)'), '1', '40'),
            ], [['option' => "{$cash->id}:cash", 'amount' => '200']]), $as, $shift)['sale'];

            // 2. The Class 5 booklist for a walk-in parent: Rs. 4,250, 2,000 by card and 2,500 cash.
            $checkout->handle($cart([
                $line($unit('Crescent English Reader 5'), '1', '950'),
                $line($unit('Lyceum Mathematics 5'), '1', '1150'),
                $line($unit('Indus Urdu Kitab 5'), '1', '480'),
                $line($unit('Bright Science 5'), '1', '890'),
                $line($unit('Register 200 pages (A4)', 'Single line'), '4', '180'),
                $line($unit('Roshan ball pen', 'Blue'), '2', '30'),
            ], [['option' => "{$bank->id}:card", 'amount' => '2000', 'reference' => 'Auth 482913'], ['option' => "{$cash->id}:cash", 'amount' => '2500']]), $as, $shift);

            // 3. A dozen registers on Mrs. Farah's account.
            $farah = Customer::query()->where('name', 'Mrs. Farah Siddiqui')->first();
            if ($farah) {
                $checkout->handle($cart([
                    $line($unit('Register 200 pages (A4)', 'Double line', base: false), '1', '2000'),
                ], [], ['customer_id' => $farah->id, 'credit' => '2000']), $as, $shift);
            }

            // 4. One pen from the first sale comes back.
            $checkout->handle($cart([], [['option' => "{$cash->id}:cash", 'amount' => '30']], [
                'return_sale_id' => $first->id,
                'returns' => [['sale_item_id' => $first->items->first()->id, 'quantity' => '1']],
            ]), $as, $shift);

            // Close: 2,000 float + 100 + 2,250 − 30 = 4,320 expected; 4,300 counted.
            $shifts->close($shift, '4300', 'Rs. 20 short; probably change given twice.', $cashier);

            // School documents, by the owner.
            Auth::guard('web')->setUser($owner);
            $sunrise = Customer::query()->where('name', 'Sunrise Grammar School')->first();
            $greenValley = Customer::query()->where('name', 'Green Valley School')->first();
            $docLine = fn (?int $unitId, string $quantity, string $price, string $discount = '0') => ['product_unit_id' => $unitId, 'quantity' => $quantity, 'unit_price' => $price, 'discount_percent' => $discount];

            if ($sunrise) {
                app(SaveQuotation::class)->handle(null, $sunrise, today(), today()->addDays(15), [
                    $docLine($unit('Crescent English Reader 5'), '30', '855', '5'),
                    $docLine($unit('Lyceum Mathematics 5'), '30', '1035', '5'),
                ], note: 'Prices include delivery to the school. Valid for 15 days.');
            }

            if ($greenValley) {
                $order = app(SaveSalesOrder::class)->handle(null, $greenValley, today(), today()->addDays(10), [
                    $docLine($unit('Crescent English Reader 5'), '20', '855'),
                    $docLine($unit('Indus Urdu Kitab 5'), '20', '432'),
                ], note: 'Deliver to the school office, attention Mrs. Ayesha Malik.');

                app(RecordPayment::class)->handle($greenValley, 'in', $bank, PaymentMethod::Bank, '10000', today(), referenceNo: 'IBFT 77120', document: $order);

                [$english, $urdu] = $order->items->all();
                app(DeliverOrder::class)->handle($order, [$english->id => '10', $urdu->id => '20'], today(), note: 'First lot; the rest of the readers next week.');
            }

            Auth::guard('web')->forgetUser();
        });
    }
}
