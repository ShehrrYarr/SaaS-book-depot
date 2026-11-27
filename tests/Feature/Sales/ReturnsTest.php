<?php

namespace Tests\Feature\Sales;

use App\Enums\PartyEntryType;
use App\Livewire\Shop\Pos\Terminal;
use App\Livewire\Shop\Sales\Show as SalePage;
use App\Models\PartyLedgerEntry;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Services\Money\PartyLedger;
use App\Services\Money\VoidDocument;
use App\Services\Parties\SaveCustomer;
use App\Services\Sales\ReturnExceedsSale;
use App\Services\Sales\SaleRefused;
use App\Support\Decimal;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesCatalog;
use Tests\Concerns\CreatesShops;
use Tests\Concerns\SellsAtTheTill;
use Tests\TestCase;

class ReturnsTest extends TestCase
{
    use CreatesCatalog, CreatesShops, RefreshDatabase, SellsAtTheTill;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpTill();
    }

    public function test_returns_against_an_invoice_refund_what_was_paid_and_add_up_exactly(): void
    {
        // 3 readers (2,850) + a register (180) = 3,030, less Rs. 100 on the bill: the readers' share is 94.06.
        $sale = $this->checkout($this->cart([$this->line($this->reader, '3'), $this->line($this->register, '1')], [$this->cash('2930')], ['discount' => '100']))['sale'];
        $readerLine = $sale->items->first();
        $this->assertSame('94.06', $readerLine->discount_share);
        $this->assertSame('2755.94', $readerLine->net_amount);

        // One reader back: a third of 2,755.94.
        $first = $this->checkout($this->cart([], [$this->cash('918.65')], [
            'return_sale_id' => $sale->id,
            'returns' => [['sale_item_id' => $readerLine->id, 'quantity' => '1']],
            'expected_total' => '-918.65',
        ]))['return'];
        $this->assertSame('SR-00001', $first->number);
        $this->assertSame('918.65', $first->total);
        $this->assertSame('918.65', $first->refunded);
        $this->assertSame('18', Decimal::trim($this->reader->fresh()->onHand()));
        $this->assertSame('2011.35', $this->cash->fresh()->balance);

        // The last two get exactly what's left of the line.
        $second = $this->checkout($this->cart([], [$this->cash('1837.29')], [
            'return_sale_id' => $sale->id,
            'returns' => [['sale_item_id' => $readerLine->id, 'quantity' => '2']],
        ]))['return'];
        $this->assertSame('1837.29', $second->total);
        $this->assertSame('2755.94', Decimal::round(Decimal::add($first->total, $second->total), 2));
        $this->assertSame('3.000', $readerLine->fresh()->returned_quantity);

        $this->expectException(ReturnExceedsSale::class);
        $this->checkout($this->cart([], [$this->cash('1')], ['return_sale_id' => $sale->id, 'returns' => [['sale_item_id' => $readerLine->id, 'quantity' => '1']]]));
    }

    public function test_an_exchange_is_one_transaction_and_voiding_it_undoes_both_halves(): void
    {
        $original = $this->checkout($this->cart([$this->line($this->reader, '1')], [$this->cash('950')]))['sale'];

        // The reader comes back and six registers (1,080) go out: 130 to pay, 200 handed over.
        $till = Livewire::actingAs($this->shop->primaryAdmin(), 'web')->test(Terminal::class);
        $till->call('findSale', 'inv-00001')->assertReturned(fn ($result) => $result['ok'] && $result['sale']['items'][0]['returnable'] === '1');
        $cart = $this->cart([$this->line($this->register, '6')], [$this->cash('200')], [
            'return_sale_id' => $original->id,
            'returns' => [['sale_item_id' => $original->items->sole()->id, 'quantity' => '1']],
            'expected_total' => '130',
        ]);
        $cart['lines'][0]['list_price'] = '180';
        $till->call('checkout', $cart, [])->assertReturned(fn ($result) => $result['ok'] && $result['change'] === '70.00' && $result['return']['number'] === 'SR-00001');

        $exchange = Sale::query()->latest('id')->first();
        $return = SaleReturn::query()->sole();
        $this->assertSame($exchange->id, $return->exchange_sale_id);
        $this->assertSame('950.00', $return->exchanged);
        $this->assertSame('0.00', $return->refunded);
        $this->assertSame('950.00', $exchange->exchange_credit);
        $this->assertSame('130.00', $exchange->paid);
        $this->assertSame('0.00', $exchange->credit);
        $this->assertSame('20', Decimal::trim($this->reader->fresh()->onHand()));
        $this->assertSame('44', Decimal::trim($this->register->fresh()->onHand()));
        $this->assertSame('1080.00', $this->cash->fresh()->balance);

        // The return alone can't be voided; voiding the sale undoes the whole exchange.
        try {
            app(VoidDocument::class)->handle($return, 'Mistake');
            $this->fail('The exchange return should not void alone.');
        } catch (DomainException $e) {
            $this->assertStringContainsString($exchange->number, $e->getMessage());
        }
        Livewire::actingAs($this->shop->primaryAdmin(), 'web')->test(SalePage::class, ['sale' => $exchange])
            ->call('confirmVoid')->set('voidReason', 'Customer changed their mind')->call('void')->assertHasNoErrors();

        $this->assertTrue($exchange->fresh()->isVoided());
        $this->assertTrue($return->fresh()->isVoided());
        $this->assertSame('19', Decimal::trim($this->reader->fresh()->onHand()));
        $this->assertSame('50', Decimal::trim($this->register->fresh()->onHand()));
        $this->assertSame('950.00', $this->cash->fresh()->balance);
        $this->assertSame('0.000', $original->items->sole()->fresh()->returned_quantity);
    }

    public function test_a_customers_return_can_come_off_their_account_and_a_sale_with_returns_cant_be_voided(): void
    {
        $customer = app(SaveCustomer::class)->handle(null, ['type' => 'individual', 'name' => 'Mrs. Farah', 'price_level' => 'retail']);
        $sale = $this->checkout($this->cart([$this->line($this->register, '5')], [], ['customer_id' => $customer->id, 'credit' => '900']))['sale'];
        $this->assertSame('900.00', $customer->fresh()->balance);

        $return = $this->checkout($this->cart([], [], [
            'customer_id' => $customer->id,
            'return_sale_id' => $sale->id,
            'returns' => [['sale_item_id' => $sale->items->sole()->id, 'quantity' => '2']],
            'credit' => '360',
        ]))['return'];
        $this->assertSame('360.00', $return->credited);
        $this->assertSame('540.00', $customer->fresh()->balance);
        $this->assertSame('-360.00', PartyLedgerEntry::query()->where('type', PartyEntryType::SaleReturn)->sole()->amount);
        $this->assertSame($customer->fresh()->balance, app(PartyLedger::class)->balanceFromLedger($customer));

        try {
            app(VoidDocument::class)->handle($sale, 'Wrong');
            $this->fail('A sale with returns should not be voidable.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('SR-00001', $e->getMessage());
        }

        app(VoidDocument::class)->handle($return, 'Entered by mistake');
        app(VoidDocument::class)->handle($sale->fresh(), 'Entered by mistake');
        $this->assertSame('0.00', $customer->fresh()->balance);
        $this->assertSame('50', Decimal::trim($this->register->fresh()->onHand()));
    }

    public function test_returns_without_a_receipt_and_walk_in_rules(): void
    {
        $return = $this->checkout($this->cart([], [$this->cash('180')], [
            'returns' => [['unit_id' => $this->base($this->register), 'quantity' => '1', 'unit_price' => '180']],
        ]))['return'];
        $this->assertNull($return->sale_id);
        $this->assertSame('51', Decimal::trim($this->register->fresh()->onHand()));
        $this->assertSame('-180.00', $this->cash->fresh()->balance);

        $this->expectException(SaleRefused::class);
        $this->checkout($this->cart([], [], ['returns' => [['unit_id' => $this->base($this->register), 'quantity' => '1', 'unit_price' => '180']], 'credit' => '180']));
    }
}
