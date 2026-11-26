<?php

namespace Database\Seeders;

use App\Enums\CustomerType;
use App\Enums\PaymentMethod;
use App\Enums\PriceLevel;
use App\Models\Account;
use App\Models\Customer;
use App\Models\ExpenseCategory;
use App\Models\Payment;
use App\Models\ProductUnit;
use App\Models\Shop;
use App\Models\Supplier;
use App\Services\Money\OpeningBalance;
use App\Services\Money\RecordExpense;
use App\Services\Money\RecordPayment;
use App\Services\Money\RecordTransfer;
use App\Services\Money\SaveAccount;
use App\Services\Parties\SaveCustomer;
use App\Services\Parties\SaveSupplier;
use App\Services\Purchasing\RecordPurchaseBill;
use App\Services\Purchasing\RecordPurchaseReturn;
use App\Support\Tenancy\CurrentShop;

/**
 * Money and purchasing for a demo shop that already has the demo catalog:
 * a bank account with a card machine, suppliers with bills on credit, a
 * payment from the bank, a return, customers and schools with balances, an
 * expense and a cash deposit. Every name is made up. Skips a shop that
 * already has suppliers.
 */
class DemoAccountsSeeder
{
    public function seed(Shop $shop): void
    {
        CurrentShop::runAs($shop, function () {
            if (Supplier::query()->exists()) {
                return;
            }

            $unit = fn (string $product, ?string $option = null) => ProductUnit::query()->where('is_base', true)
                ->whereHas('variant', fn ($v) => $v->when($option, fn ($q) => $q->where('option1', $option))
                    ->whereHas('product', fn ($p) => $p->where('name', $product)))->value('id');
            $dozen = fn (string $product, string $option) => ProductUnit::query()->where('is_base', false)
                ->whereHas('variant', fn ($v) => $v->where('option1', $option)->whereHas('product', fn ($p) => $p->where('name', $product)))->value('id');

            // Accounts
            $cash = Account::cashInHand();
            app(OpeningBalance::class)->set($cash, '35000');
            $bank = app(SaveAccount::class)->handle(null, [
                'name' => 'Meezan Bank', 'bank_name' => 'Meezan Bank', 'account_title' => 'Al-Noor Book Depot',
                'account_number' => 'PK00 MEZN 0000 0012 3456 7890', 'card_machine' => 'Meezan POS', 'opening_balance' => '250000',
            ]);

            // Suppliers
            $books = app(SaveSupplier::class)->handle(null, [
                'name' => 'Urdu Bazaar Book Distributors', 'contact_person' => 'Haji Rafiq', 'phone' => '042 3732 0000', 'city' => 'Lahore',
                'notes' => '25% on textbooks, 30 days credit', 'opening_balance' => '18000',
            ]);
            $paper = app(SaveSupplier::class)->handle(null, [
                'name' => 'Noor Paper Mills', 'contact_person' => 'Kashif Noor', 'phone' => '0301 0000000', 'city' => 'Lahore',
            ]);

            // A textbook bill on credit, a paper bill paid partly in cash, a payment from the bank, a return
            $textbooks = app(RecordPurchaseBill::class)->handle($books, today()->subDays(12), [
                ['product_unit_id' => $unit('Crescent English Reader 5'), 'quantity' => '30', 'unit_cost' => '950', 'discount_percent' => '25'],
                ['product_unit_id' => $unit('Lyceum Mathematics 5'), 'quantity' => '20', 'unit_cost' => '1150', 'discount_percent' => '25'],
                ['product_unit_id' => $unit('Bright Science 5'), 'quantity' => '24', 'unit_cost' => '890', 'discount_percent' => '25'],
            ], 'UBD-2231', otherCharges: '600');

            app(RecordPurchaseBill::class)->handle($paper, today()->subDays(6), [
                ['product_unit_id' => $dozen('Register 200 pages (A4)', 'Single line'), 'quantity' => '5', 'unit_cost' => '1500'],
                ['product_unit_id' => $dozen('Register 200 pages (A4)', 'Double line'), 'quantity' => '3', 'unit_cost' => '1500'],
            ], 'NPM-118', discount: '300', payment: ['amount' => '5000', 'account' => $cash, 'method' => PaymentMethod::Cash]);

            app(RecordPayment::class)->handle($books, Payment::OUT, $bank, PaymentMethod::Bank, '40000', today()->subDays(3), referenceNo: 'IBFT 55102');

            $science = $textbooks->items->firstWhere('variant_id', ProductUnit::query()->find($unit('Bright Science 5'))->variant_id);
            app(RecordPurchaseReturn::class)->handle($books, today()->subDay(), [
                ['product_unit_id' => $unit('Bright Science 5'), 'quantity' => '2', 'unit_cost' => $science->landedUnitCost(), 'bill_item_id' => $science->id],
            ], $textbooks, note: 'Pages misprinted');

            // Customers and schools
            $greenValley = Customer::query()->where('name', 'Green Valley School')->first();
            if ($greenValley) {
                app(SaveCustomer::class)->handle($greenValley, $greenValley->only(['type', 'name', 'contact_person', 'phone', 'city']) + [
                    'price_level' => PriceLevel::School, 'credit_limit' => '200000', 'opening_balance' => '45000',
                ]);
                app(RecordPayment::class)->handle($greenValley, Payment::IN, $bank, PaymentMethod::Bank, '20000', today()->subDays(2), referenceNo: 'Cheque deposit');
            }
            $sunrise = Customer::query()->where('name', 'Sunrise Grammar School')->first();
            $sunrise?->update(['price_level' => PriceLevel::School]);

            $teacher = app(SaveCustomer::class)->handle(null, [
                'type' => CustomerType::Individual, 'name' => 'Mrs. Farah Siddiqui', 'phone' => '0333 0000000', 'city' => 'Lahore',
                'price_level' => PriceLevel::Retail, 'credit_limit' => '10000', 'opening_balance' => '3500', 'notes' => 'Teacher, buys for her tuition centre',
            ]);
            app(RecordPayment::class)->handle($teacher, Payment::IN, $bank, PaymentMethod::Card, '2000', today());
            app(SaveCustomer::class)->handle(null, [
                'type' => CustomerType::Individual, 'name' => 'City Photocopy Centre', 'phone' => '0345 0000000', 'city' => 'Lahore',
                'price_level' => PriceLevel::Wholesale,
            ]);

            // Running costs and banking
            $category = fn (string $name) => ExpenseCategory::query()->where('name', $name)->firstOrFail();
            app(RecordExpense::class)->handle($category('Electricity & utilities'), $cash, '6400', today()->subDays(4), 'LESCO');
            app(RecordExpense::class)->handle($category('Tea & refreshments'), $cash, '850', today());
            app(RecordTransfer::class)->handle($cash, $bank, '15000', today()->subDays(1), 'Deposit slip 4471');
        });
    }
}
