<?php

namespace Tests\Feature\Sales;

use App\Enums\OrderStatus;
use App\Enums\QuotationStatus;
use App\Livewire\Shop\Orders\Deliver as DeliverPage;
use App\Livewire\Shop\Orders\Form as OrderForm;
use App\Livewire\Shop\Payments\Create as PaymentForm;
use App\Livewire\Shop\PrintSettings;
use App\Livewire\Shop\Quotations\Form as QuotationForm;
use App\Livewire\Shop\Quotations\Show as QuotationPage;
use App\Models\Payment;
use App\Models\Quotation;
use App\Models\Sale;
use App\Models\SalesOrder;
use App\Services\Money\VoidDocument;
use App\Services\Orders\SaveSalesOrder;
use App\Services\Parties\SaveCustomer;
use App\Services\Sales\SaleRefused;
use App\Support\Decimal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesCatalog;
use Tests\Concerns\CreatesShops;
use Tests\Concerns\SellsAtTheTill;
use Tests\TestCase;

class OrdersAndPrintingTest extends TestCase
{
    use CreatesCatalog, CreatesShops, RefreshDatabase, SellsAtTheTill;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpTill();
    }

    public function test_a_schools_quotation_becomes_an_order_delivered_in_parts_against_an_advance(): void
    {
        $owner = $this->shop->primaryAdmin();
        $school = app(SaveCustomer::class)->handle(null, ['type' => 'school', 'name' => 'Green Valley School', 'price_level' => 'school', 'phone' => '0300-1234567']);
        $dozen = $this->register->units()->where('is_base', false)->value('id');

        // 10 readers at the school price (850) less 10%, and 2 dozen registers (1,700 a dozen).
        Livewire::withQueryParams(['customer' => $school->id])->actingAs($owner, 'web')->test(QuotationForm::class)
            ->assertSet('customerId', (string) $school->id)
            ->call('pickFirst', $this->reader->sku)
            ->set('lines.0.quantity', '10')
            ->set('lines.0.discount_percent', '10')
            ->call('pickFirst', $this->register->sku)
            ->set('lines.1.unit_id', $dozen)
            ->set('lines.1.quantity', '2')
            ->assertSet('lines.0.unit_price', '850')
            ->assertSet('lines.1.unit_price', '1700')
            ->call('save')
            ->assertHasNoErrors();

        $quotation = Quotation::query()->sole();
        $this->assertSame('QT-00001', $quotation->number);
        $this->assertSame('11050.00', $quotation->total); // 7,650 + 3,400
        $this->assertSame('850.00', $quotation->discount);

        Livewire::actingAs($owner, 'web')->test(QuotationPage::class, ['quotation' => $quotation])->call('convert')->assertRedirect();
        $order = SalesOrder::query()->sole();
        $this->assertSame('SO-00001', $order->number);
        $this->assertSame(QuotationStatus::Converted, $quotation->fresh()->status);
        $this->assertSame('11050.00', $order->total);

        // An advance of 5,000 goes on the school's account.
        Livewire::withQueryParams(['customer' => $school->id, 'order' => $order->id])->actingAs($owner, 'web')
            ->test(PaymentForm::class, ['kind' => 'customer'])
            ->set('amount', '5000')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertTrue(Payment::query()->sole()->document->is($order));
        $this->assertSame('-5000.00', $school->fresh()->balance);

        // First delivery: 6 readers and both dozens.
        [$readers, $registers] = $order->items->all();
        Livewire::actingAs($owner, 'web')->test(DeliverPage::class, ['order' => $order])
            ->assertSet("quantities.{$readers->id}", '10')
            ->set("quantities.{$readers->id}", '6')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect();

        $first = Sale::query()->sole();
        $this->assertSame('7990.00', $first->total); // 6 × 850 less 10% = 4,590, plus 3,400
        $this->assertSame('7990.00', $first->credit);
        $this->assertSame($order->id, $first->sales_order_id);
        $this->assertSame('2990.00', $school->fresh()->balance);
        $this->assertSame(OrderStatus::Partial, $order->fresh()->status);
        $this->assertSame('26', Decimal::trim($this->register->fresh()->onHand())); // 50 − 24

        // An order line can't go below what's been delivered.
        try {
            app(SaveSalesOrder::class)->handle($order->fresh(), $school, today(), null, [
                ['id' => $readers->id, 'product_unit_id' => $readers->product_unit_id, 'quantity' => '5', 'unit_price' => '850', 'discount_percent' => '10'],
                ['id' => $registers->id, 'product_unit_id' => $registers->product_unit_id, 'quantity' => '2', 'unit_price' => '1700'],
            ]);
            $this->fail('An order line should not drop below what was delivered.');
        } catch (SaleRefused $e) {
            $this->assertStringContainsString('delivered already', $e->getMessage());
        }

        // The rest goes out; voiding that delivery reopens it.
        Livewire::actingAs($owner, 'web')->test(DeliverPage::class, ['order' => $order->fresh()])
            ->assertSet("quantities.{$readers->id}", '4')
            ->call('save')->assertHasNoErrors();
        $second = Sale::query()->latest('id')->first();
        $this->assertSame('3060.00', $second->total);
        $this->assertSame(OrderStatus::Completed, $order->fresh()->status);

        app(VoidDocument::class)->handle($second, 'Delivered to the wrong school');
        $this->assertSame(OrderStatus::Partial, $order->fresh()->status);
        $this->assertSame('6.000', $readers->fresh()->delivered_quantity);
        $this->assertSame('2990.00', $school->fresh()->balance);

        $this->actingAs($owner, 'web');
        $this->get(route('shop.orders.show', ['shop' => $this->shop, 'order' => $order]))->assertOk()->assertSee('INV-00001')->assertSee('RCT-00001');
        $this->get(route('shop.orders.print', ['shop' => $this->shop, 'order' => $order]))->assertOk()->assertSee('Sales order')->assertSee('6 delivered');
        $this->get(route('shop.quotations.print', ['shop' => $this->shop, 'quotation' => $quotation]))->assertOk()->assertSee('Quotation')->assertSee('10% off');
    }

    public function test_a_new_order_can_be_made_directly(): void
    {
        $school = app(SaveCustomer::class)->handle(null, ['type' => 'school', 'name' => 'Sunrise Grammar', 'price_level' => 'school']);

        Livewire::actingAs($this->shop->primaryAdmin(), 'web')->test(OrderForm::class)
            ->set('customerId', (string) $school->id)
            ->call('pickFirst', $this->reader->sku)
            ->set('lines.0.quantity', '40')
            ->set('secondDate', today()->addWeek()->format('d/m/Y'))
            ->call('save')
            ->assertHasNoErrors();

        $order = SalesOrder::query()->sole();
        $this->assertSame('34000.00', $order->total);
        $this->assertSame(today()->addWeek()->toDateString(), $order->delivery_date->toDateString());
    }

    public function test_print_settings_change_prefixes_and_the_public_invoice_link_is_signed(): void
    {
        $owner = $this->shop->primaryAdmin();
        Livewire::actingAs($owner, 'web')->test(PrintSettings::class)
            ->set('print.header_text', 'کتابیں اور اسٹیشنری')
            ->set('print.receipt_width', '58')
            ->set('prefixes.sale', 'bd-')
            ->assertSee('BD-00123')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('58', $this->shop->fresh()->setting('print.receipt_width'));
        $sale = $this->checkout($this->cart([$this->line($this->register, '1')], [$this->cash('180')]))['sale'];
        $this->assertSame('BD-00001', $sale->number);

        $this->actingAs($owner, 'web');
        $this->get(route('shop.sales.receipt', ['shop' => $this->shop, 'sale' => $sale]))->assertOk()->assertSee('کتابیں اور اسٹیشنری')->assertSee('bd-w58', false);

        // Duplicate prefixes are refused.
        Livewire::actingAs($owner, 'web')->test(PrintSettings::class)
            ->set('prefixes.quotation', 'BD-')
            ->call('save')
            ->assertHasErrors('prefixes');

        $other = $this->checkout($this->cart([$this->line($this->register, '1')], [$this->cash('180')]))['sale'];
        auth('web')->logout();
        $url = $sale->publicUrl();
        $this->get($url)->assertOk()->assertSee($sale->number)->assertSee($this->shop->name);
        // The signature is for this invoice only.
        $this->get(str_replace('/invoice/'.$sale->id, '/invoice/'.$other->id, $url))->assertForbidden();
        $this->get(route('shop.public.invoice', ['shop' => $this->shop, 'sale' => $sale]))->assertForbidden();
    }
}
