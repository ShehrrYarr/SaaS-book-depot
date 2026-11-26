<?php

namespace Tests\Feature\Money;

use App\Enums\PaymentMethod;
use App\Enums\StockMovementType;
use App\Livewire\Shop\Payments\Create as PaymentForm;
use App\Livewire\Shop\PurchaseReturns\Create as ReturnForm;
use App\Livewire\Shop\Purchases\Create as BillForm;
use App\Livewire\Shop\Purchases\Show as BillPage;
use App\Models\Account;
use App\Models\Payment;
use App\Models\PurchaseBill;
use App\Models\PurchaseReturn;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Services\Inventory\StockChange;
use App\Services\Inventory\StockService;
use App\Services\Money\AccountLedger;
use App\Services\Money\PartyLedger;
use App\Services\Money\SaveAccount;
use App\Services\Money\VoidDocument;
use App\Services\Parties\SaveSupplier;
use App\Services\Purchasing\RecordPurchaseBill;
use App\Services\Purchasing\RecordPurchaseReturn;
use App\Services\Purchasing\ReturnExceedsBill;
use App\Support\Decimal;
use App\Support\Tenancy\CurrentShop;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesCatalog;
use Tests\Concerns\CreatesShops;
use Tests\TestCase;

class PurchasingTest extends TestCase
{
    use CreatesCatalog, CreatesShops, RefreshDatabase;

    /** Phase 3's acceptance test: buy stock on credit, pay the supplier from a bank account, check the balances. */
    public function test_stock_bought_on_credit_and_paid_from_the_bank_updates_every_balance(): void
    {
        $shop = $this->createShop();
        $register = $this->product($shop, [
            'variants' => [['retail_price' => '180', 'cost_price' => '120', 'opening_stock' => '10']],
            'packs' => [['unit_id' => $this->unitId($shop, 'Dozen'), 'factor' => '12', 'retail_price' => '2000']],
        ])->variants->first();
        CurrentShop::set($shop);
        $owner = $shop->primaryAdmin();
        $dozen = $register->units->firstWhere('is_base', false);
        $supplier = app(SaveSupplier::class)->handle(null, ['name' => 'Noor Paper Mills']);
        $bank = app(SaveAccount::class)->handle(null, ['name' => 'Meezan Bank', 'opening_balance' => '50000']);

        Livewire::withQueryParams(['supplier' => $supplier->id])
            ->actingAs($owner, 'web')
            ->test(BillForm::class)
            ->assertSet('supplierId', (string) $supplier->id)
            ->call('pickFirst', $dozen->barcode)
            ->call('pickFirst', $dozen->barcode)
            ->assertSet('lines.0.quantity', '2')
            ->assertSet('lines.0.unit_cost', '1440') // 12 × the usual cost of 120
            ->set('lines.0.quantity', '5')
            ->set('lines.0.unit_cost', '1500')
            ->set('supplierInvoiceNo', 'NPM-118')
            ->set('otherCharges', '300')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect();

        $bill = PurchaseBill::query()->sole();
        $this->assertSame('PB-00001', $bill->number);
        $this->assertSame('7800.00', $bill->total); // 5 × 1,500 + 300 freight
        $this->assertSame('70', Decimal::trim($register->fresh()->onHand())); // 10 + 5 dozen
        $this->assertSame('130.0000', $bill->items->sole()->landed_cost); // 7,800 / 60
        $this->assertSame('128.5714', $register->fresh()->avg_cost); // (10 × 120 + 60 × 130) / 70
        $this->assertSame('130.0000', $register->fresh()->cost_price);
        $this->assertSame('7800.00', $supplier->fresh()->balance);
        $movement = StockMovement::query()->where('type', StockMovementType::Purchase)->sole();
        $this->assertSame('5 Dozen', $movement->enteredAs());

        Livewire::withQueryParams(['supplier' => $supplier->id, 'bill' => $bill->id])
            ->actingAs($owner, 'web')
            ->test(PaymentForm::class, ['kind' => 'supplier'])
            ->assertSet('amount', '7800')
            ->set('amount', '5000')
            ->set('paidVia', "{$bank->id}:bank")
            ->set('referenceNo', 'IBFT 55102')
            ->call('save')
            ->assertHasNoErrors();

        $payment = Payment::query()->sole();
        $this->assertSame('PAY-00001', $payment->number);
        $this->assertTrue($payment->document->is($bill));
        $this->assertSame('2800.00', $supplier->fresh()->balance);
        $this->assertSame('45000.00', $bank->fresh()->balance);
        $this->assertSame($supplier->fresh()->balance, app(PartyLedger::class)->balanceFromLedger($supplier));
        $this->assertSame($bank->fresh()->balance, app(AccountLedger::class)->balanceFromLedger($bank));

        $this->actingAs($owner, 'web');
        $this->get(route('shop.suppliers.show', ['shop' => $shop, 'supplier' => $supplier]))
            ->assertOk()->assertSee('PB-00001')->assertSee('PAY-00001')->assertSee('Rs. 2,800');
        $this->get(route('shop.purchases.show', ['shop' => $shop, 'bill' => $bill]))->assertOk()->assertSee('NPM-118');
    }

    public function test_the_bill_discount_and_charges_are_spread_over_the_lines_by_value(): void
    {
        $shop = $this->createShop();
        $reader = $this->product($shop, ['name' => 'Reader', 'variants' => [['retail_price' => '950']]])->variants->first();
        $maths = $this->product($shop, ['name' => 'Maths', 'variants' => [['retail_price' => '1150']]])->variants->first();
        CurrentShop::set($shop);
        $supplier = app(SaveSupplier::class)->handle(null, ['name' => 'Book Distributors']);

        $bill = app(RecordPurchaseBill::class)->handle($supplier, today(), [
            ['product_unit_id' => $reader->baseUnit->id, 'quantity' => '30', 'unit_cost' => '950', 'discount_percent' => '25'],
            ['product_unit_id' => $maths->baseUnit->id, 'quantity' => '20', 'unit_cost' => '1150', 'discount_percent' => '25'],
        ], discount: '1500', otherCharges: '600', payment: ['amount' => '10000', 'account' => Account::cashInHand(), 'method' => PaymentMethod::Cash]);

        // Lines: 21,375 + 17,250 = 38,625; total 38,625 − 1,500 + 600 = 37,725
        $this->assertSame('38625.00', $bill->subtotal);
        $this->assertSame('37725.00', $bill->total);
        $this->assertSame('695.8981', $bill->items[0]->landed_cost); // 21,375 × 37,725/38,625 / 30
        $this->assertSame('842.4029', $bill->items[1]->landed_cost); // 17,250 × 37,725/38,625 / 20
        $this->assertSame('27725.00', $supplier->fresh()->balance);
        $this->assertSame('-10000.00', Account::cashInHand()->balance);
    }

    public function test_a_return_against_a_bill_is_limited_to_what_is_left_and_leaves_at_its_cost(): void
    {
        $shop = $this->createShop();
        $book = $this->product($shop, ['variants' => [['retail_price' => '890', 'cost_price' => '600', 'opening_stock' => '10']]])->variants->first();
        CurrentShop::set($shop);
        $supplier = app(SaveSupplier::class)->handle(null, ['name' => 'Book Distributors']);
        $bill = app(RecordPurchaseBill::class)->handle($supplier, today(), [
            ['product_unit_id' => $book->baseUnit->id, 'quantity' => '10', 'unit_cost' => '700'],
        ]);
        $this->assertSame('650.0000', $book->fresh()->avg_cost);

        Livewire::withQueryParams(['bill' => $bill->id])
            ->actingAs($shop->primaryAdmin(), 'web')
            ->test(ReturnForm::class)
            ->assertSet('supplierId', (string) $supplier->id)
            ->assertCount('lines', 1)
            ->assertSet('lines.0.unit_cost', '700')
            ->set('lines.0.quantity', '11')
            ->call('save')
            ->assertHasErrors('lines.0.quantity')
            ->set('lines.0.quantity', '4')
            ->set('refundNow', '1000')
            ->call('save')
            ->assertHasNoErrors();

        $return = PurchaseReturn::query()->sole();
        $this->assertSame('PR-00001', $return->number);
        $this->assertSame('2800.00', $return->total);
        $this->assertSame('16', Decimal::trim($book->fresh()->onHand()));
        $this->assertSame('637.5000', $book->fresh()->avg_cost); // (20 × 650 − 4 × 700) / 16
        $this->assertSame('5200.00', $supplier->fresh()->balance); // 7,000 − 2,800 + 1,000 refunded
        $this->assertSame('1000.00', Account::cashInHand()->balance);
        $this->assertSame('4.000', $bill->items->sole()->fresh()->returned_quantity);

        $this->expectException(ReturnExceedsBill::class);
        app(RecordPurchaseReturn::class)->handle($supplier, today(), [
            ['product_unit_id' => $book->baseUnit->id, 'quantity' => '7', 'unit_cost' => '700', 'bill_item_id' => $bill->items->sole()->id],
        ], $bill);
    }

    public function test_voiding_a_bill_reverses_its_stock_and_balance_unless_the_stock_has_gone(): void
    {
        $shop = $this->createShop();
        $book = $this->product($shop, ['variants' => [['retail_price' => '890', 'cost_price' => '600', 'opening_stock' => '10']]])->variants->first();
        CurrentShop::set($shop);
        $owner = $shop->primaryAdmin();
        $supplier = app(SaveSupplier::class)->handle(null, ['name' => 'Book Distributors']);
        $bill = app(RecordPurchaseBill::class)->handle($supplier, today(), [
            ['product_unit_id' => $book->baseUnit->id, 'quantity' => '10', 'unit_cost' => '700'],
        ], payment: ['amount' => '2000', 'account' => Account::cashInHand(), 'method' => PaymentMethod::Cash]);

        $return = app(RecordPurchaseReturn::class)->handle($supplier, today(), [
            ['product_unit_id' => $book->baseUnit->id, 'quantity' => '1', 'unit_cost' => '700', 'bill_item_id' => $bill->items->sole()->id],
        ], $bill);

        try {
            app(VoidDocument::class)->handle($bill, 'Wrong supplier');
            $this->fail('A bill with returns was voided.');
        } catch (DomainException $e) {
            $this->assertStringContainsString($return->number, $e->getMessage());
        }

        app(VoidDocument::class)->handle($return, 'Entered by mistake');
        $this->assertSame('0.000', $bill->items->sole()->fresh()->returned_quantity);
        $this->assertSame('650.0000', $book->fresh()->avg_cost);

        // Sell (remove) 15 of the 20, so the 10 bought can't all come back out.
        app(StockService::class)->apply([new StockChange($book->id, '-15')], StockMovementType::Adjustment);

        Livewire::actingAs($owner, 'web')->test(BillPage::class, ['bill' => $bill])
            ->call('confirmVoid')
            ->set('voidReason', 'Wrong supplier')
            ->call('void')
            ->assertHasErrors('voidReason');
        $this->assertFalse($bill->fresh()->isVoided());

        app(StockService::class)->apply([new StockChange($book->id, '10', '650')], StockMovementType::Adjustment);

        Livewire::actingAs($owner, 'web')->test(BillPage::class, ['bill' => $bill])
            ->call('confirmVoid')
            ->set('voidReason', 'Wrong supplier')
            ->set('voidPayments', true)
            ->call('void')
            ->assertHasNoErrors();

        $this->assertTrue($bill->fresh()->isVoided());
        $this->assertTrue(Payment::query()->sole()->isVoided(), 'The payment made with it is voided too.');
        $this->assertSame('5', Decimal::trim($book->fresh()->onHand()));
        $this->assertSame('0.00', $supplier->fresh()->balance);
        $this->assertSame('0.00', Account::cashInHand()->balance);
    }

    public function test_items_that_do_not_track_stock_cannot_be_bought_on_a_bill(): void
    {
        $shop = $this->createShop();
        $service = $this->product($shop, ['name' => 'Book covering', 'track_stock' => false, 'variants' => [['retail_price' => '50']]])->variants->first();
        CurrentShop::set($shop);
        $supplier = app(SaveSupplier::class)->handle(null, ['name' => 'Anyone']);

        $this->expectException(\InvalidArgumentException::class);
        app(RecordPurchaseBill::class)->handle($supplier, today(), [['product_unit_id' => $service->baseUnit->id, 'quantity' => '1', 'unit_cost' => '10']]);
    }

    public function test_another_shops_suppliers_and_bills_cannot_be_opened(): void
    {
        $a = $this->createShop();
        $book = $this->product($a, ['variants' => [['retail_price' => '890']]])->variants->first();
        $b = $this->createShop([], 'owner@b.test');
        [$supplier, $bill] = CurrentShop::runAs($a, function () use ($book) {
            $supplier = app(SaveSupplier::class)->handle(null, ['name' => 'Book Distributors']);

            return [$supplier, app(RecordPurchaseBill::class)->handle($supplier, today(), [
                ['product_unit_id' => $book->units()->where('is_base', true)->value('id'), 'quantity' => '1', 'unit_cost' => '700'],
            ])];
        });

        CurrentShop::runAs($b, fn () => $this->assertSame(0, Supplier::query()->count()));

        $this->actingAs($b->primaryAdmin(), 'web');
        $this->get(route('shop.suppliers.show', ['shop' => $b, 'supplier' => $supplier->id]))->assertNotFound();
        $this->get(route('shop.purchases.show', ['shop' => $b, 'bill' => $bill->id]))->assertNotFound();
    }
}
