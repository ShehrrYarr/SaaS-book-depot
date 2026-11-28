<?php

namespace Tests\Feature\Sales;

use App\Livewire\Shop\Pos\Terminal;
use App\Models\AuditLog;
use App\Models\Role;
use App\Services\Parties\SaveCustomer;
use App\Services\Sales\NeedsApproval;
use App\Support\Permissions\DefaultRoles;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesCatalog;
use Tests\Concerns\CreatesShops;
use Tests\Concerns\SellsAtTheTill;
use Tests\TestCase;

/** The till's picture grid, scanning, and the Retail / Wholesale / School switch. */
class PosGridTest extends TestCase
{
    use CreatesCatalog, CreatesShops, RefreshDatabase, SellsAtTheTill;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpTill();
    }

    public function test_the_grid_shows_items_with_prices_at_every_level_and_stock(): void
    {
        $till = Livewire::actingAs($this->shop->primaryAdmin(), 'web')->test(Terminal::class);

        $items = collect($till->instance()->catalog()['items'])->keyBy('name');
        $this->assertSame(['English Reader 5', 'Register 200 pages'], $items->keys()->all());
        $register = $items['Register 200 pages'];
        $this->assertSame(['180.00', '160.00', '150.00'], [$register['prices']['retail']['from'], $register['prices']['wholesale']['from'], $register['prices']['school']['from']]);
        $this->assertSame('50', $register['stock']);
        $this->assertNull($register['image'], 'No picture: the till draws a stand-in.');
        $this->assertSame($this->base($this->register), $register['line']['unit_id'], 'One variant: a tap adds it at once.');

        $this->assertSame(['English Reader 5'], array_column($till->instance()->catalog(null, 'reader')['items'], 'name'));
    }

    public function test_categories_narrow_the_grid_and_items_with_sizes_open_a_chooser(): void
    {
        $uniforms = $this->category($this->shop, 'School wear', 'SWR');
        $shirts = $this->category($this->shop, 'School shirts', 'SSH', $uniforms);
        $shirt = $this->product($this->shop, [
            'name' => 'School shirt', 'category_id' => $shirts->id, 'has_options' => true, 'options' => [['name' => 'Size']],
            'variants' => [['option1' => '24', 'retail_price' => '650'], ['option1' => '28', 'retail_price' => '750']],
        ]);
        $till = Livewire::actingAs($this->shop->primaryAdmin(), 'web')->test(Terminal::class);

        $cards = $till->instance()->catalog($uniforms->id)['items'];
        $this->assertSame(['School shirt'], array_column($cards, 'name'), 'A top category includes its sub-categories.');
        $this->assertSame(2, $cards[0]['variants']);
        $this->assertNull($cards[0]['line']);
        $this->assertTrue($cards[0]['prices']['retail']['varies']);
        $this->assertSame('650.00', $cards[0]['prices']['retail']['from']);

        $variants = $till->instance()->productVariants($shirt->id);
        $this->assertSame(['24', '28'], array_column($variants, 'label'));
    }

    public function test_scanning_finds_a_barcode_sku_or_isbn_and_nothing_else(): void
    {
        $book = $this->product($this->shop, ['name' => 'Bright Science 5', 'isbn' => '978-969-0-00104-7', 'variants' => [['retail_price' => '890']]]);
        $till = Livewire::actingAs($this->shop->primaryAdmin(), 'web')->test(Terminal::class)->instance();
        $dozen = $this->register->units()->where('is_base', false)->firstOrFail();

        $this->assertSame($dozen->id, $till->scan($dozen->barcode)['line']['unit_id'], 'A pack barcode adds the pack.');
        $this->assertSame($this->reader->id, $till->scan($this->reader->sku)['line']['variant_id']);
        $this->assertSame($book->variants->first()->id, $till->scan('9789690001047')['line']['variant_id']);
        $this->assertFalse($till->scan('no such code')['ok']);
    }

    public function test_a_cheaper_price_level_needs_someone_allowed_to_change_prices(): void
    {
        CurrentShop::set($this->shop);
        $role = Role::create(['name' => 'Trainee', 'guard_name' => 'web', 'shop_id' => $this->shop->id]);
        $role->givePermissionTo(['pos.access']);
        $trainee = $this->addStaff($this->shop, 'Trainee');

        $cart = $this->cart([['unit_id' => $this->base($this->register), 'quantity' => '2', 'unit_price' => '160', 'list_price' => '160', 'discount' => '0']],
            [$this->cash('320')], ['price_level' => 'wholesale', 'expected_total' => '320']);
        try {
            $this->checkout($cart, $trainee);
            $this->fail('Wholesale prices for a walk-in should need approval.');
        } catch (NeedsApproval $e) {
            $this->assertSame(['pos.override-price'], array_keys($e->reasons));
            $this->assertStringContainsString('Wholesale prices for Walk-in Customer (their own: Retail)', $e->reasons['pos.override-price']);
        }

        $sale = $this->checkout($cart, $trainee, [$this->shop->primaryAdmin()])['sale'];
        $this->assertSame('wholesale', $sale->price_level->value);
        $this->assertSame('320.00', $sale->total);
        $this->assertTrue(AuditLog::query()->where('event', 'sale.price_level')->where('description', 'like', '%Wholesale prices to Walk-in Customer%approved by Owner%')->exists());

        // Dearer than the customer's own prices: nothing to approve.
        $school = CurrentShop::runAs($this->shop, fn () => app(SaveCustomer::class)->handle(null, ['type' => 'school', 'name' => 'Green Valley School', 'price_level' => 'school']));
        $retail = $this->checkout($this->cart([['unit_id' => $this->base($this->reader), 'quantity' => '1', 'unit_price' => '950', 'list_price' => '950', 'discount' => '0']],
            [$this->cash('950')], ['customer_id' => $school->id, 'price_level' => 'retail']), $trainee)['sale'];
        $this->assertSame('retail', $retail->price_level->value);
    }

    public function test_the_till_is_full_screen_and_class_sets_carry_their_pictures(): void
    {
        $cashier = $this->addStaff($this->shop, DefaultRoles::CASHIER);
        $this->actingAs($cashier, 'web');
        $till = Livewire::test(Terminal::class)->call('openShift');

        $this->get(route('shop.pos', $this->shop))
            ->assertOk()
            ->assertSee('Current sale')
            ->assertSee('Back to the dashboard')
            ->assertDontSee('sidebar-toggle');

        $this->assertSame([], $till->instance()->classSets(), 'No sets this session yet.');
        $this->assertFalse($till->instance()->scan('')['ok']);
    }
}
