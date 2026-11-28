<?php

use App\Http\Controllers\Admin\AdminLogoutController;
use App\Http\Controllers\Admin\StartImpersonationController;
use App\Http\Controllers\DemoSignInController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\Shop\ImportTemplateController;
use App\Http\Controllers\Shop\LabelSheetController;
use App\Http\Controllers\Shop\LeaveImpersonationController;
use App\Http\Controllers\Shop\PrintController;
use App\Http\Controllers\Shop\ProductImageController;
use App\Http\Controllers\Shop\ShopLogoutController;
use App\Http\Controllers\Shop\StatementController;
use App\Http\Controllers\ShopLogoController;
use App\Livewire\Admin;
use App\Livewire\Auth\FindShop;
use App\Livewire\Shop;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web routes
|--------------------------------------------------------------------------
| Moving between the guest pages (find shop, logins) and the app (portal,
| shop) is always a full page load: they use different layouts. Inside the
| app, links use wire:navigate.
|
| The local-only SPA playground lives in routes/dev.php and is loaded from
| bootstrap/app.php.
*/

// The public landing page, and "Find your shop" for staff signing in.
Route::get('/', LandingController::class)->name('home');
Route::livewire('login', FindShop::class)->name('find-shop');
Route::get('media/shops/{shop}/logo', ShopLogoController::class)->name('media.shop-logo');

// Demo site only (BOOKDEPOT_DEMO): one-click sign-in as a demo shop's staff member.
Route::get('try/{role}', DemoSignInController::class)->middleware('throttle:20,1')->name('demo.try');

/*
| Super Admin portal (guard: admin)
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::livewire('login', Admin\Auth\Login::class)->middleware('guest:admin')->name('login');

    Route::middleware('auth:admin')->group(function () {
        Route::post('logout', AdminLogoutController::class)->name('logout');

        Route::livewire('/', Admin\Dashboard::class)->name('dashboard');
        Route::livewire('shops', Admin\Shops\Index::class)->name('shops.index');
        Route::livewire('shops/create', Admin\Shops\Create::class)->name('shops.create');
        Route::livewire('shops/{shop}', Admin\Shops\Show::class)->name('shops.show');
        Route::post('shops/{shop}/impersonate', StartImpersonationController::class)->name('shops.impersonate');
        Route::livewire('activity', Admin\Activity::class)->name('activity');
    });
});

/*
| A shop's app (guard: web). The `shop` middleware makes {shop} the current
| shop before anything else runs; `shop.member` checks the signed-in user
| belongs to it and that it's active.
*/
Route::prefix('shop/{shop}')->name('shop.')->middleware('shop')->group(function () {
    Route::livewire('login', Shop\Auth\Login::class)->name('login');

    // A customer's copy of an invoice, from the signed link sent by WhatsApp (no sign-in).
    Route::get('invoice/{sale}', [PrintController::class, 'publicInvoice'])->middleware('signed')->whereNumber('sale')->name('public.invoice');

    Route::middleware(['auth:web', 'shop.member'])->group(function () {
        Route::post('logout', ShopLogoutController::class)->name('logout');
        Route::post('support/leave', LeaveImpersonationController::class)->name('impersonation.leave');

        Route::livewire('/', Shop\Dashboard::class)->name('dashboard');
        Route::livewire('account', Shop\Account::class)->name('account');

        // Product pictures: every member sees them (the till shows them to cashiers).
        Route::get('media/products/{product}/image', [ProductImageController::class, 'product'])->whereNumber('product')->name('media.product');
        Route::get('media/variants/{variant}/image', [ProductImageController::class, 'variant'])->whereNumber('variant')->name('media.variant');

        // Selling: the till, shifts, sales and customer returns. Pages showing
        // documents check who may see them (own sales, or sales.view-all).
        Route::livewire('pos', Shop\Pos\Terminal::class)->middleware('can:pos.access')->name('pos');
        Route::livewire('shifts', Shop\Shifts\Index::class)->name('shifts.index');
        Route::livewire('shifts/{shift}', Shop\Shifts\Show::class)->whereNumber('shift')->name('shifts.show');
        Route::livewire('sales', Shop\Sales\Index::class)->name('sales.index');
        Route::livewire('sales/{sale}', Shop\Sales\Show::class)->whereNumber('sale')->name('sales.show');
        Route::get('sales/{sale}/receipt', [PrintController::class, 'sale'])->whereNumber('sale')->name('sales.receipt');
        Route::get('sales/{sale}/invoice', [PrintController::class, 'saleInvoice'])->whereNumber('sale')->name('sales.invoice');
        Route::livewire('sale-returns', Shop\SaleReturns\Index::class)->name('sale-returns.index');
        Route::livewire('sale-returns/{saleReturn}', Shop\SaleReturns\Show::class)->whereNumber('saleReturn')->name('sale-returns.show');
        Route::get('sale-returns/{saleReturn}/receipt', [PrintController::class, 'saleReturn'])->whereNumber('saleReturn')->name('sale-returns.receipt');
        Route::get('sale-returns/{saleReturn}/a4', [PrintController::class, 'saleReturnA4'])->whereNumber('saleReturn')->name('sale-returns.a4');

        // Quotations and sales orders (school documents)
        Route::middleware('can:orders.manage')->group(function () {
            Route::livewire('quotations', Shop\Quotations\Index::class)->name('quotations.index');
            Route::livewire('quotations/create', Shop\Quotations\Form::class)->name('quotations.create');
            Route::livewire('quotations/{quotation}', Shop\Quotations\Show::class)->whereNumber('quotation')->name('quotations.show');
            Route::livewire('quotations/{quotation}/edit', Shop\Quotations\Form::class)->whereNumber('quotation')->name('quotations.edit');
            Route::get('quotations/{quotation}/print', [PrintController::class, 'quotation'])->whereNumber('quotation')->name('quotations.print');
            Route::livewire('orders', Shop\Orders\Index::class)->name('orders.index');
            Route::livewire('orders/create', Shop\Orders\Form::class)->name('orders.create');
            Route::livewire('orders/{order}', Shop\Orders\Show::class)->whereNumber('order')->name('orders.show');
            Route::livewire('orders/{order}/edit', Shop\Orders\Form::class)->whereNumber('order')->name('orders.edit');
            Route::livewire('orders/{order}/deliver', Shop\Orders\Deliver::class)->whereNumber('order')->name('orders.deliver');
            Route::get('orders/{order}/print', [PrintController::class, 'order'])->whereNumber('order')->name('orders.print');
        });

        // Catalog and stock
        Route::middleware('can:products.view')->group(function () {
            Route::livewire('products', Shop\Catalog\Products\Index::class)->name('products.index');
            Route::livewire('products/{product}', Shop\Catalog\Products\Show::class)->whereNumber('product')->name('products.show');
            Route::livewire('stock', Shop\Inventory\Stock::class)->name('stock.index');
            Route::livewire('stock/history', Shop\Inventory\Movements::class)->name('stock.movements');
            Route::livewire('labels', Shop\Catalog\Labels::class)->name('labels.index');
            Route::get('labels/print', LabelSheetController::class)->name('labels.print');
            Route::livewire('class-sets', Shop\ClassSets\Index::class)->name('class-sets.index');
        });

        Route::middleware('can:products.manage')->group(function () {
            Route::livewire('products/create', Shop\Catalog\Products\Form::class)->name('products.create');
            Route::livewire('products/{product}/edit', Shop\Catalog\Products\Form::class)->whereNumber('product')->name('products.edit');
            Route::livewire('categories', Shop\Catalog\Categories::class)->name('categories.index');
            Route::livewire('catalog-setup', Shop\Catalog\Setup::class)->name('catalog.setup');
            Route::livewire('class-sets/create', Shop\ClassSets\Form::class)->name('class-sets.create');
            Route::livewire('class-sets/{classSet}/edit', Shop\ClassSets\Form::class)->whereNumber('classSet')->name('class-sets.edit');
        });

        Route::middleware('can:products.import')->group(function () {
            Route::livewire('products/import', Shop\Catalog\Import::class)->name('products.import');
            Route::get('products/import/template', ImportTemplateController::class)->name('products.import.template');
        });

        Route::middleware('can:stock.adjust')->group(function () {
            Route::livewire('stock/adjustments', Shop\Inventory\Adjustments\Index::class)->name('adjustments.index');
            Route::livewire('stock/adjustments/create', Shop\Inventory\Adjustments\Create::class)->name('adjustments.create');
            Route::livewire('stock/adjustments/{adjustment}', Shop\Inventory\Adjustments\Show::class)->whereNumber('adjustment')->name('adjustments.show');
        });

        // Customers and schools (one list; the Schools item opens it filtered)
        Route::middleware('can:customers.view')->group(function () {
            Route::livewire('customers', Shop\Customers\Index::class)->name('customers.index');
            Route::livewire('customers/{customer}', Shop\Customers\Show::class)->whereNumber('customer')->name('customers.show');
            Route::livewire('schools', Shop\Customers\Index::class)->name('schools.index');
            Route::get('customers/{customer}/statement', [StatementController::class, 'customer'])->whereNumber('customer')->name('customers.statement');
        });

        // Payments to and from customers or suppliers; each page checks the
        // permission for its kind (customers: payments.receive, suppliers: suppliers.manage).
        Route::livewire('payments/{kind}', Shop\Payments\Index::class)->whereIn('kind', ['customer', 'supplier'])->name('payments.index');
        Route::livewire('payments/{kind}/create', Shop\Payments\Create::class)->whereIn('kind', ['customer', 'supplier'])->name('payments.create');
        Route::livewire('payments/{payment}', Shop\Payments\Show::class)->whereNumber('payment')->name('payments.show');

        // Suppliers and purchasing
        Route::middleware('can:suppliers.manage')->group(function () {
            Route::livewire('suppliers', Shop\Suppliers\Index::class)->name('suppliers.index');
            Route::livewire('suppliers/{supplier}', Shop\Suppliers\Show::class)->whereNumber('supplier')->name('suppliers.show');
            Route::get('suppliers/{supplier}/statement', [StatementController::class, 'supplier'])->whereNumber('supplier')->name('suppliers.statement');
            Route::livewire('purchases', Shop\Purchases\Index::class)->name('purchases.index');
            Route::livewire('purchases/create', Shop\Purchases\Create::class)->name('purchases.create');
            Route::livewire('purchases/{bill}', Shop\Purchases\Show::class)->whereNumber('bill')->name('purchases.show');
            Route::livewire('purchase-returns', Shop\PurchaseReturns\Index::class)->name('purchase-returns.index');
            Route::livewire('purchase-returns/create', Shop\PurchaseReturns\Create::class)->name('purchase-returns.create');
            Route::livewire('purchase-returns/{purchaseReturn}', Shop\PurchaseReturns\Show::class)->whereNumber('purchaseReturn')->name('purchase-returns.show');
        });

        // Money: accounts, transfers, expenses (changes need accounts.manage, checked in the pages)
        Route::middleware('can:accounts.view')->group(function () {
            Route::livewire('accounts', Shop\Accounts\Index::class)->name('accounts.index');
            Route::livewire('accounts/{account}', Shop\Accounts\Show::class)->whereNumber('account')->name('accounts.show');
            Route::livewire('transfers', Shop\Transfers\Index::class)->name('transfers.index');
            Route::livewire('expenses', Shop\Expenses\Index::class)->name('expenses.index');
        });

        // Reports. The hub lists what the user may open; each report checks its own permission.
        Route::livewire('reports', Shop\Reports\Index::class)->name('reports.index');
        Route::middleware('can:reports.view')->group(function () {
            Route::livewire('reports/sales', Shop\Reports\Sales::class)->name('reports.sales');
            Route::livewire('reports/items', Shop\Reports\Items::class)->name('reports.items');
            Route::livewire('reports/payments', Shop\Reports\Payments::class)->name('reports.payments');
            Route::livewire('reports/stock-movement', Shop\Reports\Movement::class)->name('reports.movement');
            Route::livewire('reports/reorder', Shop\Reports\Reorder::class)->name('reports.reorder');
        });
        Route::middleware('can:reports.financial')->group(function () {
            Route::livewire('reports/profit-and-loss', Shop\Reports\ProfitLoss::class)->name('reports.profit');
            Route::livewire('reports/aging/{kind}', Shop\Reports\Aging::class)->whereIn('kind', ['receivable', 'payable'])->name('reports.aging');
            Route::livewire('reports/stock-valuation', Shop\Reports\Valuation::class)->name('reports.valuation');
        });
        Route::livewire('reports/cash-and-bank', Shop\Reports\CashBank::class)->middleware('can:accounts.view')->name('reports.cash');

        Route::livewire('staff', Shop\Staff\Index::class)->middleware('can:users.manage')->name('staff.index');
        Route::livewire('activity', Shop\Activity::class)->middleware('can:audit.view')->name('activity');

        Route::middleware('can:roles.manage')->group(function () {
            Route::livewire('roles', Shop\Roles\Index::class)->name('roles.index');
            Route::livewire('roles/create', Shop\Roles\Form::class)->name('roles.create');
            Route::livewire('roles/{role}/edit', Shop\Roles\Form::class)->name('roles.edit');
        });

        Route::livewire('settings', Shop\Settings::class)->middleware('can:settings.manage')->name('settings');
        Route::livewire('settings/printing', Shop\PrintSettings::class)->middleware('can:settings.manage')->name('settings.printing');
    });
});
