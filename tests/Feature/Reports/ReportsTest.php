<?php

namespace Tests\Feature\Reports;

use App\Enums\AccountTransactionType;
use App\Enums\PartyEntryType;
use App\Enums\PaymentMethod;
use App\Livewire\Shop\Dashboard;
use App\Livewire\Shop\Reports\Items;
use App\Livewire\Shop\Reports\Sales;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\Admin;
use App\Models\Customer;
use App\Models\ExpenseCategory;
use App\Models\PartyLedgerEntry;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\Supplier;
use App\Services\Money\AccountLedger;
use App\Services\Money\PartyLedger;
use App\Services\Money\RecordExpense;
use App\Services\Money\RecordPayment;
use App\Services\Money\VoidDocument;
use App\Services\Parties\SaveCustomer;
use App\Services\Parties\SaveSupplier;
use App\Services\Reports\AgingReport;
use App\Services\Reports\CashBankReport;
use App\Services\Reports\ItemSalesReport;
use App\Services\Reports\PaymentsReport;
use App\Services\Reports\ProfitAndLoss;
use App\Services\Reports\SalesReport;
use App\Services\Reports\StockReports;
use App\Services\Sales\RecordSale;
use App\Support\Decimal;
use App\Support\Permissions\DefaultRoles;
use App\Support\Reports\Period;
use App\Support\Tenancy\CurrentShop;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;
use Tests\Concerns\CreatesCatalog;
use Tests\Concerns\CreatesShops;
use Tests\Concerns\SellsAtTheTill;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use CreatesCatalog, CreatesShops, RefreshDatabase, SellsAtTheTill;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpTill();
    }

    private function school(string $name = 'Green Valley School'): Customer
    {
        return app(SaveCustomer::class)->handle(null, ['type' => 'school', 'name' => $name, 'price_level' => 'school', 'phone' => '0300 1234567']);
    }

    /**
     * A day of trading: a cash sale, a school's sale part by card and part on
     * account, a cash refund, the school paying by bank, and an expense.
     *
     * @return array{school: Customer, sale: Sale}
     */
    private function trade(): array
    {
        $school = $this->school();

        // 2 registers + 1 reader at retail = 1,310 in cash.
        $sale = $this->checkout($this->cart([$this->line($this->register, '2'), $this->line($this->reader, '1')], [$this->cash('1310')]))['sale'];

        // The school buys a reader at its price (850): 300 by card, 550 on account.
        $this->checkout($this->cart([$this->line($this->reader, '1', '850')], [$this->card('300')], ['customer_id' => $school->id, 'credit' => '550']));

        // One register comes back from the cash sale: 180 refunded in cash.
        $this->checkout($this->cart([], [$this->cash('180')], [
            'return_sale_id' => $sale->id,
            'returns' => [['sale_item_id' => $sale->items->first()->id, 'quantity' => '1']],
        ]));

        // The school pays 200 by bank transfer; the shop pays 100 for tea in cash.
        app(RecordPayment::class)->handle($school, 'in', $this->bank, PaymentMethod::Bank, '200', today());
        app(RecordExpense::class)->handle(ExpenseCategory::query()->firstOrFail(), $this->cash, '100', today());

        return ['school' => $school->fresh(), 'sale' => $sale];
    }

    /** Phase 5's acceptance test: every report and the dashboard agree with the ledgers. */
    public function test_report_and_dashboard_figures_match_the_ledgers(): void
    {
        ['school' => $school] = $this->trade();
        $today = Period::make('today');

        // Sales: 1,310 + 850, less 180 returned.
        $sales = app(SalesReport::class)->totals($today);
        $this->assertSame(2, $sales['invoices']);
        $this->assertSame('2160.00', $sales['sales']);
        $this->assertSame('180.00', $sales['returns']);
        $this->assertSame('1980.00', $sales['net']);
        $this->assertSame('550.00', $sales['credit']);

        // Payment methods agree with the money accounts' ledgers.
        $pay = app(PaymentsReport::class)->summary($today);
        $this->assertSame('1310.00', $pay['methods']['cash']['sales']);
        $this->assertSame('180.00', $pay['methods']['cash']['refunds']);
        $this->assertSame('300.00', $pay['methods']['card']['sales']);
        $this->assertSame('200.00', $pay['methods']['bank']['received']);
        $ledgerSum = fn (Account $account, array $types) => Decimal::round((string) AccountTransaction::query()
            ->where('account_id', $account->id)->whereIn('type', array_map(fn ($t) => $t->value, $types))->sum('amount'));
        $this->assertSame($ledgerSum($this->cash, [AccountTransactionType::Sale, AccountTransactionType::SaleRefund]), $pay['methods']['cash']['net']);
        $this->assertSame($ledgerSum($this->bank, [AccountTransactionType::Sale, AccountTransactionType::CustomerPayment]),
            Decimal::round(Decimal::add($pay['methods']['card']['net'], $pay['methods']['bank']['net'])));
        $this->assertSame('2160.00', Decimal::round(Decimal::add(Decimal::add($pay['sales']['paid'], $pay['sales']['credit']), $pay['sales']['exchange'])));

        // Profit: revenue 1,980; cost 2×120 + 700 + 700 − 120 = 1,520.
        $items = app(ItemSalesReport::class)->totals($today);
        $this->assertSame('1980.00', $items['revenue']);
        $this->assertSame('1520.00', $items['cost']);
        $this->assertSame('460.00', $items['profit']);
        $this->assertSame('23.2', $items['margin']);
        $byItem = app(ItemSalesReport::class)->query($today)->get()->keyBy('name');
        $this->assertSame(['2', '0'], [Decimal::trim($byItem['English Reader 5']->sold), Decimal::trim($byItem['English Reader 5']->returned)]);
        $this->assertSame(['2', '1'], [Decimal::trim($byItem['Register 200 pages']->sold), Decimal::trim($byItem['Register 200 pages']->returned)]);

        $pl = app(ProfitAndLoss::class)->statement($today);
        $this->assertSame('1980.00', $pl['revenue']);
        $this->assertSame('1520.00', $pl['cost']);
        $this->assertSame('460.00', $pl['gross']);
        $this->assertSame('100.00', $pl['expenses_total']);
        $this->assertSame('360.00', $pl['net']);

        // Aging adds up to the customers' ledgers and cached balances.
        $aging = app(AgingReport::class);
        $rows = $aging->parties(Customer::class, today());
        $this->assertCount(1, $rows);
        $this->assertSame('350.00', $rows->sole()['balance']);
        $this->assertSame('350.00', $rows->sole()['buckets']['current']);
        $this->assertSame($school->balance, $rows->sole()['balance']);
        $this->assertSame(Decimal::round((string) PartyLedgerEntry::query()->where('party_type', 'customer')->sum('amount')), $aging->totals($rows)['balance']);

        // Cash & bank closing balances are the accounts' balances.
        $cash = app(CashBankReport::class)->summary($today);
        foreach ($cash['accounts'] as $row) {
            $this->assertSame($row['account']->fresh()->balance, $row['closing']);
            $this->assertSame(app(AccountLedger::class)->balanceFromLedger($row['account']), $row['closing']);
        }

        // Stock: closing quantities are the stock on hand; the value is stock × average cost.
        $stock = app(StockReports::class);
        foreach ($stock->movement($today)->get() as $variant) {
            $this->assertSame(Decimal::trim(ProductVariant::query()->findOrFail($variant->id)->onHand()), Decimal::trim($variant->closing));
        }
        $movement = $stock->movementTotals($today);
        $this->assertSame('-4', Decimal::trim($movement->sold));
        $this->assertSame('1', Decimal::trim($movement->customer_returns));
        $expectedValue = Decimal::round(Decimal::add(Decimal::mul($this->register->fresh()->onHand(), $this->register->fresh()->avg_cost), Decimal::mul($this->reader->fresh()->onHand(), $this->reader->fresh()->avg_cost)));
        $this->assertSame($expectedValue, Decimal::round($stock->valuationSummary()['totals']->cost_value));

        // The dashboard shows the same figures.
        Livewire::actingAs($this->shop->primaryAdmin(), 'web')->test(Dashboard::class)
            ->assertSee('Sales today')->assertSee('Rs. 1,980')
            ->assertSee('Gross profit this month')->assertSee('Rs. 460')
            ->assertSee('Who owes the most')->assertSee('Green Valley School')
            ->assertSee('Best sellers this month');
    }

    public function test_aging_settles_the_oldest_charges_first_and_leaves_out_voided_documents(): void
    {
        $school = $this->school();
        $parties = app(PartyLedger::class);
        $day = fn (int $daysAgo) => CarbonImmutable::today()->subDays($daysAgo);

        $parties->post($school, '1000', PartyEntryType::Opening, $day(100));
        $parties->post($school, '500', PartyEntryType::Sale, $day(45));
        $parties->post($school, '300', PartyEntryType::Sale, $day(5));
        $parties->post($school, '-1200', PartyEntryType::Payment, $day(2));

        // A credit sale 95 days ago that was voided today: neither half counts.
        $this->actingAs($this->shop->primaryAdmin(), 'web');
        $voided = app(RecordSale::class)->handle($school, [['product_unit_id' => $this->base($this->reader), 'quantity' => '1', 'unit_price' => '850']], date: $day(95));
        app(VoidDocument::class)->handle($voided, 'Entered twice');

        $aging = app(AgingReport::class);
        $row = $aging->parties(Customer::class, today())->sole();
        $this->assertSame('600.00', $row['balance']);
        $this->assertSame(['current' => '300.00', 'days_31' => '300.00', 'days_61' => '0.00', 'days_90' => '0.00'], $row['buckets']);
        $this->assertSame($day(45)->toDateString(), $row['oldest']->toDateString());
        $this->assertSame($school->fresh()->balance, $row['balance']);

        // As of 50 days ago the sale wasn't void yet, and the 45-day-old charge didn't exist.
        $then = $aging->parties(Customer::class, $day(50))->sole();
        $this->assertSame('1850.00', $then['balance']);
        $this->assertSame(['current' => '0.00', 'days_31' => '1850.00', 'days_61' => '0.00', 'days_90' => '0.00'], $then['buckets']);

        // A customer paid in advance isn't listed.
        $advance = app(SaveCustomer::class)->handle(null, ['type' => 'individual', 'name' => 'Mrs. Farah', 'price_level' => 'retail']);
        $parties->post($advance, '-500', PartyEntryType::Payment, $day(3));
        $this->assertCount(1, $aging->parties(Customer::class, today()));

        // Suppliers age the same way.
        $supplier = app(SaveSupplier::class)->handle(null, ['name' => 'Paramount Books']);
        $parties->post($supplier, '5000', PartyEntryType::Purchase, $day(70));
        $parties->post($supplier, '2000', PartyEntryType::Purchase, $day(10));
        $parties->post($supplier, '-4000', PartyEntryType::Payment, $day(1));
        $owed = $aging->parties(Supplier::class, today())->sole();
        $this->assertSame(['current' => '2000.00', 'days_31' => '0.00', 'days_61' => '1000.00', 'days_90' => '0.00'], $owed['buckets']);

        // The page lists them, with a link to each ledger.
        $this->get(route('shop.reports.aging', ['shop' => $this->shop, 'kind' => 'receivable']))->assertOk()->assertSee('Green Valley School')->assertSee('Rs. 600');
        $this->get(route('shop.reports.aging', ['shop' => $this->shop, 'kind' => 'payable']))->assertOk()->assertSee('Paramount Books')->assertSee('Rs. 3,000');
    }

    public function test_every_report_opens_for_the_shop_admin_and_the_statement_prints(): void
    {
        ['school' => $school] = $this->trade();
        $this->actingAs($this->shop->primaryAdmin(), 'web');

        $pages = [
            'shop.reports.index' => 'Reports',
            'shop.reports.sales' => 'Sales summary',
            'shop.reports.items' => 'Sales &amp; profit by item',
            'shop.reports.payments' => 'Payment methods',
            'shop.reports.profit' => 'Profit &amp; loss',
            'shop.reports.valuation' => 'Stock valuation',
            'shop.reports.movement' => 'Stock movement by item',
            'shop.reports.reorder' => 'Low stock &amp; reorder',
            'shop.reports.cash' => 'Cash &amp; bank summary',
        ];
        foreach ($pages as $route => $title) {
            $this->get(route($route, ['shop' => $this->shop]))->assertOk()->assertSee($title, false);
        }

        $this->get(route('shop.reports.sales', ['shop' => $this->shop, 'by' => 'customer']))->assertOk()->assertSee('Green Valley School');
        $this->get(route('shop.reports.sales', ['shop' => $this->shop, 'period' => 'custom', 'from' => '01/07/2026', 'to' => today()->format('d/m/Y')]))->assertOk();
        $this->get(route('shop.reports.items', ['shop' => $this->shop, 'by' => 'category']))->assertOk();

        $this->get(route('shop.customers.statement', ['shop' => $this->shop, 'customer' => $school]))
            ->assertOk()->assertSee('Statement')->assertSee('Green Valley School')->assertSee('Please pay the balance of Rs. 350');
        $this->get(route('shop.customers.show', ['shop' => $this->shop, 'customer' => $school]))->assertOk()->assertSee('Print statement');

        // Another shop's customer can't be printed from this shop.
        $other = $this->createShop(['name' => 'Other Depot', 'slug' => 'other-depot'], 'owner@other.test');
        $theirs = CurrentShop::runAs($other, fn () => app(SaveCustomer::class)->handle(null, ['type' => 'individual', 'name' => 'Their customer', 'price_level' => 'retail']));
        CurrentShop::set($this->shop);
        $this->get(route('shop.customers.statement', ['shop' => $this->shop, 'customer' => $theirs->id]))->assertNotFound();
    }

    public function test_reports_need_their_permissions(): void
    {
        $this->trade();

        $cashier = $this->addStaff($this->shop, DefaultRoles::CASHIER);
        $this->actingAs($cashier, 'web');
        $this->get(route('shop.reports.index', ['shop' => $this->shop]))->assertForbidden();
        $this->get(route('shop.reports.sales', ['shop' => $this->shop]))->assertForbidden();
        $this->get(route('shop.reports.profit', ['shop' => $this->shop]))->assertForbidden();
        Livewire::actingAs($cashier, 'web')->test(Dashboard::class)
            ->assertSee('Your sales today')->assertDontSee('Sales this month')->assertDontSee('Gross profit');

        // Inventory managers have the sales and stock reports, without cost or profit.
        $manager = $this->addStaff($this->shop, DefaultRoles::INVENTORY_MANAGER);
        $this->actingAs($manager, 'web');
        $this->get(route('shop.reports.index', ['shop' => $this->shop]))->assertOk()->assertSee('Sales by item')->assertDontSee('Profit &amp; loss', false);
        $this->get(route('shop.reports.sales', ['shop' => $this->shop]))->assertOk();
        $this->get(route('shop.reports.movement', ['shop' => $this->shop]))->assertOk();
        $this->get(route('shop.reports.items', ['shop' => $this->shop]))->assertOk()->assertSee('English Reader 5')->assertDontSee('Gross profit')->assertDontSee('Margin');
        $this->get(route('shop.reports.profit', ['shop' => $this->shop]))->assertForbidden();
        $this->get(route('shop.reports.valuation', ['shop' => $this->shop]))->assertForbidden();
        $this->get(route('shop.reports.aging', ['shop' => $this->shop, 'kind' => 'receivable']))->assertForbidden();
        $this->get(route('shop.reports.cash', ['shop' => $this->shop]))->assertForbidden();
        Livewire::actingAs($manager, 'web')->test(Items::class)->call('sortBy', 'profit')->assertSet('sort', 'revenue');
    }

    public function test_reports_download_as_excel_with_the_same_figures(): void
    {
        $this->trade();
        $this->actingAs($this->shop->primaryAdmin(), 'web');

        $component = Livewire::test(Items::class)->call('export');
        $component->assertFileDownloaded('sales-and-profit-by-item-'.now()->format('Y-m-d').'.xlsx');

        $rows = $this->readSpreadsheet(base64_decode($component->effects['download']['content']));
        $this->assertSame('Sales and profit by item', $rows[1][0]);
        $headings = array_search('Item', array_column($rows, 0), true);
        $this->assertSame(['Item', 'Category', 'Unit', 'Sold', 'Returned', 'Revenue (without GST)', 'Cost of goods', 'Profit', 'Margin %'], $rows[$headings]);
        $total = end($rows);
        $this->assertSame('Total', $total[0]);
        $this->assertEquals(1980, $total[5]);
        $this->assertEquals(1520, $total[6]);
        $this->assertEquals(460, $total[7]);

        Livewire::test(Sales::class)->set('by', 'customer')->call('export')->assertFileDownloaded('sales-by-customer-'.now()->format('Y-m-d').'.xlsx');
    }

    public function test_report_periods(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-27 10:00'));

        $this->assertSame(['2026-07-01', '2026-11-27'], [Period::make('this_fy')->fromDate(), Period::make('this_fy')->toDate()]);
        $this->assertSame(['2025-07-01', '2026-06-30'], [Period::make('last_fy')->fromDate(), Period::make('last_fy')->toDate()]);
        $this->assertSame(['2026-10-01', '2026-10-31'], [Period::make('last_month')->fromDate(), Period::make('last_month')->toDate()]);
        $this->assertSame(['2026-11-23', '2026-11-27'], [Period::make('this_week')->fromDate(), Period::make('this_week')->toDate()]);
        $this->assertSame(['2026-11-01', '2026-11-27'], [Period::make('nonsense')->fromDate(), Period::make('nonsense')->toDate()]);

        $custom = Period::make('custom', '27/11/2026', '01/11/2026');
        $this->assertSame(['2026-11-01', '2026-11-27'], [$custom->fromDate(), $custom->toDate()]);
        $this->assertSame('day', $custom->grouping());
        $this->assertCount(27, $custom->buckets());
        $this->assertSame(['2026-10-05', '2026-10-31'], [$custom->previous()->fromDate(), $custom->previous()->toDate()]);

        $year = Period::make('this_fy');
        $this->assertSame('month', $year->grouping());
        $this->assertSame(['2026-07', '2026-08', '2026-09', '2026-10', '2026-11'], array_keys($year->buckets()));
    }

    public function test_the_super_admin_sees_invoice_counts_across_shops(): void
    {
        $this->trade();
        $voided = $this->checkout($this->cart([$this->line($this->register, '1')], [$this->cash('180')]))['sale'];
        app(VoidDocument::class)->handle($voided, 'Mistake');
        CurrentShop::forget();

        $this->actingAs(Admin::factory()->create(), 'admin');
        $this->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Invoices today')->assertSee('Busiest shops this month')->assertSee($this->shop->name)
            ->assertSeeText('2 invoices');
        $this->get(route('admin.shops.show', $this->shop))->assertOk()->assertSee('Usage')->assertSee('Invoices this month');
    }

    /** @return list<list<mixed>> */
    private function readSpreadsheet(string $content): array
    {
        $path = tempnam(sys_get_temp_dir(), 'bookdepot-test-');
        file_put_contents($path, $content);
        $reader = new Reader;
        $reader->open($path);
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
            break;
        }
        $reader->close();
        unlink($path);

        return $rows;
    }
}
