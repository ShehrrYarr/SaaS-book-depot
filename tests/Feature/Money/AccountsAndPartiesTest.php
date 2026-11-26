<?php

namespace Tests\Feature\Money;

use App\Enums\AccountType;
use App\Enums\CustomerType;
use App\Enums\PaymentMethod;
use App\Enums\PriceLevel;
use App\Livewire\Shop\Accounts\Index as AccountsPage;
use App\Livewire\Shop\Customers\Index as CustomersPage;
use App\Livewire\Shop\Expenses\Index as ExpensesPage;
use App\Livewire\Shop\Payments\Create as PaymentForm;
use App\Livewire\Shop\Payments\Index as PaymentsList;
use App\Livewire\Shop\Payments\Show as PaymentPage;
use App\Livewire\Shop\Transfers\Index as TransfersPage;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\Customer;
use App\Models\ExpenseCategory;
use App\Models\Payment;
use App\Models\Transfer;
use App\Services\Money\AccountLedger;
use App\Services\Money\PartyLedger;
use App\Services\Money\RecordPayment;
use App\Services\Money\SaveAccount;
use App\Services\Parties\SaveCustomer;
use App\Services\Shops\ShopProvisioner;
use App\Support\DateInput;
use App\Support\Permissions\DefaultRoles;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use LogicException;
use Tests\Concerns\CreatesShops;
use Tests\TestCase;

class AccountsAndPartiesTest extends TestCase
{
    use CreatesShops, RefreshDatabase;

    public function test_a_new_shop_gets_cash_in_hand_a_walk_in_customer_and_expense_categories_once(): void
    {
        $shop = $this->createShop();
        app(ShopProvisioner::class)->provision($shop);
        CurrentShop::set($shop);

        $cash = Account::cashInHand();
        $this->assertSame(AccountType::Cash, $cash->type);
        $this->assertTrue($cash->is_system);
        $this->assertSame(1, Account::query()->count());
        $this->assertSame(1, Customer::query()->where('is_walk_in', true)->count());
        $this->assertSame(0, Customer::query()->listed()->count(), 'The walk-in customer is hidden from lists.');
        $this->assertSame(9, ExpenseCategory::query()->count());
    }

    public function test_an_opening_balance_goes_on_the_account_and_changing_it_posts_the_difference(): void
    {
        $shop = $this->createShop();
        CurrentShop::set($shop);

        $school = app(SaveCustomer::class)->handle(null, [
            'type' => CustomerType::School, 'name' => 'Green Valley School', 'price_level' => PriceLevel::School,
            'credit_limit' => '100000', 'opening_balance' => '45000',
        ]);
        $this->assertSame('45000.00', $school->fresh()->balance);

        app(SaveCustomer::class)->handle($school, [
            'type' => 'school', 'name' => 'Green Valley School', 'price_level' => 'school', 'credit_limit' => '100000', 'opening_balance' => '40000',
        ]);

        $entries = $school->ledgerEntries()->orderBy('id')->pluck('amount')->all();
        $this->assertSame(['45000.00', '-5000.00'], $entries);
        $this->assertSame('40000.00', $school->fresh()->balance);
        $this->assertSame('40000.00', $school->fresh()->opening_balance);
        $this->assertFalse($school->fresh()->isOverCreditLimit());
        $this->assertTrue($school->fresh()->isOverCreditLimit('60001'));
    }

    public function test_a_payment_with_a_discount_settles_the_account_and_raises_cash(): void
    {
        $shop = $this->createShop();
        CurrentShop::set($shop);
        $customer = app(SaveCustomer::class)->handle(null, ['type' => 'individual', 'name' => 'Farah', 'price_level' => 'retail', 'opening_balance' => '10000']);
        $cash = Account::cashInHand();

        $payment = app(RecordPayment::class)->handle($customer, Payment::IN, $cash, PaymentMethod::Cash, '9900', today(), discount: '100');

        $this->assertSame('RCT-00001', $payment->number);
        $this->assertSame('0.00', $customer->fresh()->balance);
        $this->assertSame('9900.00', $cash->fresh()->balance);
        $this->assertSame('0.00', app(PartyLedger::class)->balanceFromLedger($customer));
        $this->assertSame($cash->fresh()->balance, app(AccountLedger::class)->balanceFromLedger($cash));
        $this->assertDatabaseHas('audit_logs', ['event' => 'payment.received', 'subject_id' => $payment->id]);
    }

    public function test_card_payments_need_an_account_with_a_card_machine(): void
    {
        $shop = $this->createShop();
        CurrentShop::set($shop);
        $customer = app(SaveCustomer::class)->handle(null, ['type' => 'individual', 'name' => 'Farah', 'price_level' => 'retail']);

        $this->expectException(InvalidArgumentException::class);
        app(RecordPayment::class)->handle($customer, Payment::IN, Account::cashInHand(), PaymentMethod::Card, '500', today());
    }

    public function test_a_cashier_receives_payments_but_cannot_refund_or_void_them(): void
    {
        $shop = $this->createShop();
        CurrentShop::set($shop);
        $cashier = $this->addStaff($shop, DefaultRoles::CASHIER);
        $customer = app(SaveCustomer::class)->handle(null, ['type' => 'individual', 'name' => 'Farah', 'price_level' => 'retail', 'opening_balance' => '3000']);
        $cash = Account::cashInHand();

        Livewire::withQueryParams(['customer' => $customer->id, 'refund' => 1])
            ->actingAs($cashier, 'web')
            ->test(PaymentForm::class, ['kind' => 'customer'])
            ->assertSet('refund', false)
            ->assertSet('amount', '3000')
            ->set('amount', '1200')
            ->set('paidVia', "{$cash->id}:cash")
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect();

        $payment = Payment::query()->sole();
        $this->assertSame('1800.00', $customer->fresh()->balance);
        $this->assertSame($cashier->id, $payment->user_id);

        Livewire::actingAs($cashier, 'web')->test(PaymentPage::class, ['payment' => $payment])
            ->call('confirmVoid')->assertForbidden();

        $this->actingAs($cashier, 'web');
        $this->get(route('shop.payments.index', ['shop' => $shop, 'kind' => 'customer']))->assertOk()->assertSee($payment->number);
        $this->get(route('shop.payments.index', ['shop' => $shop, 'kind' => 'supplier']))->assertForbidden();
        $this->get(route('shop.suppliers.index', $shop))->assertForbidden();
        $this->get(route('shop.accounts.index', $shop))->assertForbidden();
        $this->get(route('shop.purchases.index', $shop))->assertForbidden();
    }

    public function test_a_cashier_cannot_switch_the_payments_list_to_supplier_payments(): void
    {
        $shop = $this->createShop();
        CurrentShop::set($shop);

        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::actingAs($this->addStaff($shop, DefaultRoles::CASHIER), 'web')
            ->test(PaymentsList::class, ['kind' => 'customer'])
            ->set('kind', 'supplier');
    }

    public function test_the_owner_refunds_an_advance_and_voiding_a_payment_restores_both_balances(): void
    {
        $shop = $this->createShop();
        CurrentShop::set($shop);
        $owner = $shop->primaryAdmin();
        $customer = app(SaveCustomer::class)->handle(null, ['type' => 'individual', 'name' => 'Farah', 'price_level' => 'retail', 'opening_balance' => '-2000']);
        $cash = Account::cashInHand();
        app(SaveAccount::class)->handle($cash, ['opening_balance' => '5000']);

        Livewire::withQueryParams(['customer' => $customer->id, 'refund' => 1])
            ->actingAs($owner, 'web')
            ->test(PaymentForm::class, ['kind' => 'customer'])
            ->assertSet('refund', true)
            ->assertSet('amount', '2000')
            ->call('save')
            ->assertHasNoErrors();

        $refund = Payment::query()->sole();
        $this->assertSame('PAY-00001', $refund->number);
        $this->assertTrue($refund->isRefund());
        $this->assertSame('0.00', $customer->fresh()->balance);
        $this->assertSame('3000.00', $cash->fresh()->balance);

        Livewire::actingAs($owner, 'web')->test(PaymentPage::class, ['payment' => $refund])
            ->call('confirmVoid')
            ->set('voidReason', 'Customer changed their mind')
            ->call('void')
            ->assertHasNoErrors();

        $this->assertTrue($refund->fresh()->isVoided());
        $this->assertSame('-2000.00', $customer->fresh()->balance);
        $this->assertSame('5000.00', $cash->fresh()->balance);
        $this->assertSame(2, AccountTransaction::query()->where('reference_type', 'payment')->count());
        $this->assertSame($cash->fresh()->balance, app(AccountLedger::class)->balanceFromLedger($cash));
    }

    public function test_transfers_and_expenses_move_money_and_can_be_voided(): void
    {
        $shop = $this->createShop();
        CurrentShop::set($shop);
        $owner = $shop->primaryAdmin();
        $cash = Account::cashInHand();
        app(SaveAccount::class)->handle($cash, ['opening_balance' => '20000']);
        $bank = app(SaveAccount::class)->handle(null, ['name' => 'Meezan Bank', 'card_machine' => 'Meezan POS']);

        Livewire::actingAs($owner, 'web')->test(TransfersPage::class)
            ->call('openForm', $cash->id)
            ->assertSet('toAccountId', (string) $bank->id)
            ->set('amount', '15000')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::actingAs($owner, 'web')->test(ExpensesPage::class)
            ->call('openForm', $cash->id)
            ->set('categoryId', (string) ExpenseCategory::query()->where('name', 'Rent')->value('id'))
            ->set('amount', '4000')
            ->set('paidTo', 'Landlord')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('1000.00', $cash->fresh()->balance);
        $this->assertSame('15000.00', $bank->fresh()->balance);

        $transfer = Transfer::query()->sole();
        Livewire::actingAs($owner, 'web')->test(TransfersPage::class)
            ->call('confirmVoid', $transfer->id)
            ->set('voidReason', 'Deposit bounced')
            ->call('void')
            ->assertHasNoErrors();

        $this->assertSame('16000.00', $cash->fresh()->balance);
        $this->assertSame('0.00', $bank->fresh()->balance);
        $this->assertSame(['Meezan Bank (bank transfer)', 'Card · Meezan POS'], Account::paymentOptions()->where('account_id', $bank->id)->pluck('label')->all());
    }

    public function test_future_dates_are_refused(): void
    {
        $shop = $this->createShop();
        CurrentShop::set($shop);

        Livewire::actingAs($shop->primaryAdmin(), 'web')->test(ExpensesPage::class)
            ->call('openForm')
            ->set('categoryId', (string) ExpenseCategory::query()->value('id'))
            ->set('amount', '100')
            ->set('date', DateInput::format(today()->addDay()))
            ->call('save')
            ->assertHasErrors('date');
    }

    public function test_cash_in_hand_and_accounts_with_history_cannot_be_deleted(): void
    {
        $shop = $this->createShop();
        CurrentShop::set($shop);
        $owner = $shop->primaryAdmin();
        $used = app(SaveAccount::class)->handle(null, ['name' => 'HBL', 'opening_balance' => '100']);
        $unused = app(SaveAccount::class)->handle(null, ['name' => 'UBL']);

        Livewire::actingAs($owner, 'web')->test(AccountsPage::class)
            ->call('delete', Account::cashInHand()->id)
            ->call('delete', $used->id)
            ->call('delete', $unused->id);

        $this->assertSame(['Cash in Hand', 'HBL'], Account::query()->ordered()->pluck('name')->all());

        $this->expectException(LogicException::class);
        AccountTransaction::query()->firstOrFail()->delete();
    }

    public function test_customers_and_schools_share_one_list_with_their_balances(): void
    {
        $shop = $this->createShop();
        CurrentShop::set($shop);
        $owner = $shop->primaryAdmin();

        Livewire::actingAs($owner, 'web')->test(CustomersPage::class)
            ->call('openCustomerForm', null, 'school')
            ->assertSet('customerForm.price_level', 'school')
            ->set('customerForm.name', 'Sunrise Grammar School')
            ->set('customerForm.opening_balance', '12000')
            ->call('saveCustomer')
            ->assertHasNoErrors()
            ->call('openCustomerForm')
            ->set('customerForm.name', 'Mrs. Farah Siddiqui')
            ->set('customerForm.credit_limit', 'lots')
            ->call('saveCustomer')
            ->assertHasErrors('customerForm.credit_limit');

        $school = Customer::query()->where('name', 'Sunrise Grammar School')->sole();
        $this->assertSame(PriceLevel::School, $school->price_level);
        $this->assertSame('12000.00', $school->balance);

        $this->actingAs($owner, 'web');
        $this->get(route('shop.schools.index', $shop))->assertOk()->assertSee('Sunrise Grammar School')->assertSee('Rs. 12,000');
        $this->get(route('shop.customers.show', ['shop' => $shop, 'customer' => $school]))->assertOk()->assertSee('Opening balance');
        $this->get(route('shop.customers.show', ['shop' => $shop, 'customer' => Customer::walkIn()]))->assertNotFound();
    }

    public function test_another_shops_payments_and_accounts_cannot_be_opened(): void
    {
        $a = $this->createShop();
        $b = $this->createShop([], 'owner@b.test');
        $payment = CurrentShop::runAs($a, function () {
            $customer = app(SaveCustomer::class)->handle(null, ['type' => 'individual', 'name' => 'Farah', 'price_level' => 'retail']);

            return app(RecordPayment::class)->handle($customer, Payment::IN, Account::cashInHand(), PaymentMethod::Cash, '500', today());
        });
        $accountA = CurrentShop::runAs($a, fn () => Account::cashInHand());

        $this->actingAs($b->primaryAdmin(), 'web');
        $this->get(route('shop.payments.show', ['shop' => $b, 'payment' => $payment->id]))->assertNotFound();
        $this->get(route('shop.accounts.show', ['shop' => $b, 'account' => $accountA->id]))->assertNotFound();
    }
}
