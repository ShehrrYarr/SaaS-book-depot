<?php

namespace Tests\Feature\Sales;

use App\Enums\PartyEntryType;
use App\Livewire\Shop\Account as AccountPage;
use App\Livewire\Shop\Pos\Terminal;
use App\Livewire\Shop\Shifts\Show as ShiftPage;
use App\Models\AuditLog;
use App\Models\HeldSale;
use App\Models\PartyLedgerEntry;
use App\Models\Role;
use App\Models\Sale;
use App\Models\Shift;
use App\Services\Money\AccountLedger;
use App\Services\Parties\SaveCustomer;
use App\Services\Sales\NeedsApproval;
use App\Services\Sales\PricesChanged;
use App\Services\Sales\SaleMath;
use App\Services\Sales\SaleRefused;
use App\Support\Decimal;
use App\Support\Permissions\DefaultRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Concerns\CreatesCatalog;
use Tests\Concerns\CreatesShops;
use Tests\Concerns\SellsAtTheTill;
use Tests\TestCase;

class PosTest extends TestCase
{
    use CreatesCatalog, CreatesShops, RefreshDatabase, SellsAtTheTill;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpTill();
    }

    /** Phase 4's acceptance test: a sale paid partly in cash and partly by card, printed both ways, and the shift closed. */
    public function test_a_sale_paid_partly_in_cash_and_partly_by_card_prints_and_the_shift_closes(): void
    {
        $cashier = $this->addStaff($this->shop, DefaultRoles::CASHIER, ['name' => 'Bilal']);

        $till = Livewire::actingAs($cashier, 'web')->test(Terminal::class)
            ->set('openingFloat', '1000')
            ->call('openShift')
            ->assertHasNoErrors();
        $shift = Shift::query()->sole();
        $this->assertSame('1000.00', $shift->opening_float);

        // 3 registers (540) and a reader (950) = 1,490: Rs. 600 by card, Rs. 1,000 cash handed over.
        $cart = $this->cart(
            [$this->line($this->register, '3'), $this->line($this->reader, '1')],
            [$this->card('600'), $this->cash('1000')],
            ['expected_total' => '1490'],
        );
        $cart['lines'][0]['list_price'] = '180';
        $cart['lines'][1]['list_price'] = '950';

        $till->call('checkout', $cart, [])
            ->assertReturned(fn ($result) => $result['ok'] === true && $result['sale']['number'] === 'INV-00001' && $result['change'] === '110.00');

        $sale = Sale::query()->sole();
        $this->assertSame('1490.00', $sale->total);
        $this->assertSame('1490.00', $sale->paid);
        $this->assertSame('1000.00', $sale->tendered);
        $this->assertSame('110.00', $sale->change_due);
        $this->assertSame('0.00', $sale->credit);
        $this->assertSame($shift->id, $sale->shift_id);
        $this->assertEqualsCanonicalizing(['cash' => '890.00', 'card' => '600.00'], $sale->payments->mapWithKeys(fn ($p) => [$p->method->value => $p->amount])->all());
        $this->assertSame('890.00', $this->cash->fresh()->balance);
        $this->assertSame('600.00', $this->bank->fresh()->balance);
        $this->assertSame($this->bank->fresh()->balance, app(AccountLedger::class)->balanceFromLedger($this->bank));
        $this->assertSame('47', Decimal::trim($this->register->fresh()->onHand()));
        $this->assertSame('19', Decimal::trim($this->reader->fresh()->onHand()));
        $this->assertSame('120.0000', $sale->items->first()->unit_cost);

        // Both layouts print.
        $this->actingAs($cashier, 'web');
        $this->get(route('shop.sales.receipt', ['shop' => $this->shop, 'sale' => $sale]))
            ->assertOk()->assertSee('INV-00001')->assertSee('Change')->assertSee('110')->assertSee('Card · Meezan POS');
        $this->get(route('shop.sales.invoice', ['shop' => $this->shop, 'sale' => $sale]))
            ->assertOk()->assertSee('Invoice')->assertSee('English Reader 5')->assertSee('Rs. 1,490');

        // The drawer should hold the float plus the cash kept: 1,000 + 890.
        Livewire::actingAs($cashier, 'web')->test(ShiftPage::class, ['shift' => $shift])
            ->assertSee('Rs. 1,890')
            ->set('counted', '1890')
            ->call('close')
            ->assertHasNoErrors();

        $shift->refresh();
        $this->assertFalse($shift->isOpen());
        $this->assertSame('1890.00', $shift->expected_cash);
        $this->assertSame('0.00', $shift->difference);
        $this->assertTrue(AuditLog::query()->where('event', 'shift.closed')->exists());

        // Closed: the till asks for a new shift.
        Livewire::actingAs($cashier, 'web')->test(Terminal::class)->assertSet('shiftId', null)->assertSee('Open your shift');
    }

    public function test_credit_beyond_the_cashiers_role_needs_an_approvers_pin(): void
    {
        $cashier = $this->addStaff($this->shop, DefaultRoles::CASHIER);
        Role::findByName(DefaultRoles::CASHIER, 'web')->revokePermissionTo('pos.credit-sale');
        $school = app(SaveCustomer::class)->handle(null, ['type' => 'school', 'name' => 'Green Valley School', 'price_level' => 'school', 'credit_limit' => '5000']);
        $owner = $this->shop->primaryAdmin();

        Livewire::actingAs($owner, 'web')->test(AccountPage::class)
            ->set('pin', '4321')->set('pin_confirmation', '4321')->call('savePin')->assertHasNoErrors();

        $till = Livewire::actingAs($cashier, 'web')->test(Terminal::class)->call('openShift');
        // 2 registers at school prices (150) on account.
        $cart = $this->cart([$this->line($this->register, '2', '150')], [], ['customer_id' => $school->id, 'credit' => '300', 'expected_total' => '300']);
        $cart['lines'][0]['list_price'] = '150';

        $till->call('checkout', $cart, [])
            ->assertReturned(fn ($result) => $result['ok'] === false && $result['approval']['permissions'] === ['pos.credit-sale']);
        $this->assertSame(0, Sale::query()->count());

        $till->call('approve', '1111', ['pos.credit-sale'], null)
            ->assertReturned(fn ($result) => $result['ok'] === false && str_contains($result['error'], 'PIN'));

        $token = null;
        $till->call('approve', '4321', ['pos.credit-sale'], null)
            ->assertReturned(function ($result) use (&$token) {
                $token = $result['token'] ?? null;

                return $result['ok'] === true && $result['name'] === 'Owner';
            });

        $till->call('checkout', $cart, [$token])->assertReturned(fn ($result) => $result['ok'] === true);

        $sale = Sale::query()->sole();
        $this->assertSame('300.00', $sale->credit);
        $this->assertSame('300.00', $school->fresh()->balance);
        $this->assertSame('300.00', PartyLedgerEntry::query()->where('type', PartyEntryType::Sale)->sole()->amount);
        $this->assertTrue(AuditLog::query()->where('event', 'pos.approved')->where('description', 'like', '%Owner%')->exists());
    }

    public function test_discounts_over_the_roles_limit_need_approval_and_changed_prices_are_logged(): void
    {
        $cashier = $this->addStaff($this->shop, DefaultRoles::CASHIER); // up to 10% discount
        $owner = $this->shop->primaryAdmin();

        // 15% off 1,000 is over the cashier's limit.
        $cart = $this->cart([$this->line($this->reader, '1', '1000')], [$this->cash('850')], ['discount' => '150']);
        try {
            $this->checkout($cart, $cashier);
            $this->fail('A 15% discount should need approval.');
        } catch (NeedsApproval $e) {
            $this->assertSame(['pos.discount'], array_keys($e->reasons)); // cashiers may change prices
            $this->assertSame('15.00', $e->discountPercent);
        }

        $result = $this->checkout($cart, $cashier, [$owner]);
        $sale = $result['sale'];
        $this->assertSame('850.00', $sale->total);
        $this->assertSame('950.00', $sale->items->sole()->list_price);
        $this->assertSame('1000.00', $sale->items->sole()->unit_price);
        $this->assertTrue(AuditLog::query()->where('event', 'sale.discount')->where('description', 'like', '%approved by Owner%')->exists());
        $this->assertTrue(AuditLog::query()->where('event', 'sale.price_changed')->exists());

        // Within the limit the cashier needs nobody: 10% off a reader.
        $within = $this->checkout($this->cart([$this->line($this->reader, '1', null, '95')], [$this->cash('855')]), $cashier);
        $this->assertSame('855.00', $within['sale']->total);
    }

    public function test_the_walk_in_customer_cant_buy_on_credit_and_a_blocked_limit_refuses_the_sale(): void
    {
        try {
            $this->checkout($this->cart([$this->line($this->register, '1')], [], ['credit' => '180']));
            $this->fail('Walk-in credit should be refused.');
        } catch (SaleRefused $e) {
            $this->assertStringContainsString('Choose the customer', $e->getMessage());
        }

        $this->shop->putSettings(['sales.credit_limit_action' => 'block']);
        $this->shop->save();
        $customer = app(SaveCustomer::class)->handle(null, ['type' => 'individual', 'name' => 'Mrs. Farah', 'price_level' => 'retail', 'credit_limit' => '200']);

        $this->expectException(SaleRefused::class);
        $this->expectExceptionMessage('credit limit');
        $this->checkout($this->cart([$this->line($this->register, '2')], [], ['customer_id' => $customer->id, 'credit' => '360']));
    }

    public function test_a_retried_checkout_doesnt_sell_twice_and_changed_prices_are_caught(): void
    {
        $cart = $this->cart([$this->line($this->register, '1')], [$this->cash('180')]);

        $first = $this->checkout($cart);
        $second = $this->checkout($cart);

        $this->assertTrue($first['sale']->is($second['sale']));
        $this->assertSame(1, Sale::query()->count());
        $this->assertSame('49', Decimal::trim($this->register->fresh()->onHand()));

        // The till thought a register was 170; it's 180.
        $stale = $this->cart([$this->line($this->register, '1', '170')], [$this->cash('170')]);
        $stale['lines'][0]['list_price'] = '170';
        try {
            $this->checkout($stale);
            $this->fail('A stale price should be caught.');
        } catch (PricesChanged $e) {
            $this->assertSame([$this->base($this->register) => '180.00'], $e->prices);
        }
    }

    public function test_sale_maths_shares_the_discount_exactly_and_works_tax_both_ways(): void
    {
        $lines = [
            ['quantity' => '3', 'unit_price' => '33.33', 'discount' => '0', 'tax_rate' => '17'],
            ['quantity' => '1', 'unit_price' => '0.01', 'discount' => '0', 'tax_rate' => '17'],
        ];

        $exclusive = SaleMath::totals($lines, '0.05');
        $this->assertSame(['0.05', '0.00'], array_column($exclusive['lines'], 'discount_share'));
        $this->assertSame('16.99', $exclusive['tax']);
        $this->assertSame('116.94', $exclusive['total']);

        $inclusive = SaleMath::totals($lines, '0.05', inclusive: true);
        $this->assertSame('14.52', $inclusive['lines'][0]['tax_amount']);
        $this->assertSame('85.42', $inclusive['lines'][0]['net_amount']);
        $this->assertSame('99.95', $inclusive['total']);

        $this->assertSame('149.00', SaleMath::discountFrom('10%', '1490'));
        $this->assertSame('12.50', SaleMath::discountFrom('12.5%', '99.99'));
        $this->assertSame(['1', '1', '1'], SaleMath::share('3', ['100', '100', '100']));
    }

    public function test_held_carts_are_kept_for_any_till_and_resumed_once(): void
    {
        $till = Livewire::actingAs($this->shop->primaryAdmin(), 'web')->test(Terminal::class)->call('openShift');
        $till->call('hold', ['lines' => [['unit_id' => 1, 'quantity' => '2']], 'customer' => ['id' => 1, 'is_walk_in' => true]], 'Lady in blue', '360')
            ->assertReturned(fn ($result) => $result['ok'] && $result['count'] === 1);

        $held = HeldSale::query()->sole();
        $till->call('resume', $held->id)->assertReturned(fn ($result) => $result['ok'] && $result['cart']['lines'][0]['quantity'] === '2');
        $till->call('resume', $held->id)->assertReturned(fn ($result) => $result['ok'] === false);
    }

    public function test_cashiers_only_see_their_own_sales(): void
    {
        $owner = $this->shop->primaryAdmin();
        $sale = $this->checkout($this->cart([$this->line($this->register, '1')], [$this->cash('180')]), $owner)['sale'];
        $cashier = $this->addStaff($this->shop, DefaultRoles::CASHIER);

        $this->actingAs($cashier, 'web');
        $this->get(route('shop.sales.show', ['shop' => $this->shop, 'sale' => $sale]))->assertForbidden();
        $this->get(route('shop.sales.receipt', ['shop' => $this->shop, 'sale' => $sale]))->assertForbidden();
        $this->get(route('shop.sales.index', ['shop' => $this->shop]))->assertOk()->assertDontSee($sale->number);

        $this->actingAs($owner, 'web');
        $this->get(route('shop.sales.show', ['shop' => $this->shop, 'sale' => $sale]))->assertOk()->assertSee($sale->number);
        $this->get(route('shop.pos', ['shop' => $this->shop]))->assertOk();
        $this->get(route('shop.shifts.index', ['shop' => $this->shop]))->assertOk();
    }

    public function test_another_shops_sale_cant_be_opened(): void
    {
        $sale = $this->checkout($this->cart([$this->line($this->register, '1')], [$this->cash('180')]))['sale'];

        $other = $this->createShop([], 'owner@other.test');
        $this->actingAs($other->primaryAdmin(), 'web');
        $this->get(route('shop.sales.show', ['shop' => $other, 'sale' => $sale->id]))->assertNotFound();
        $this->get(route('shop.sales.receipt', ['shop' => $other, 'sale' => $sale->id]))->assertNotFound();
        $this->get(route('shop.sales.show', ['shop' => $this->shop, 'sale' => $sale->id]))->assertRedirect(); // not a member of that shop
    }

    public function test_uuid_helper_is_valid(): void
    {
        $this->assertTrue(Str::isUuid($this->cart([])['uuid']));
    }
}
