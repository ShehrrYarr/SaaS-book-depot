<?php

namespace App\Providers;

use App\Http\Middleware\EnsureShopMember;
use App\Http\Middleware\SetCurrentShop;
use App\Models\Account;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Product;
use App\Models\PurchaseBill;
use App\Models\PurchaseReturn;
use App\Models\Quotation;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\SalesOrder;
use App\Models\Shift;
use App\Models\StockAdjustment;
use App\Models\Supplier;
use App\Models\Transfer;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One per request/job (scoped, so it never leaks between requests).
        $this->app->scoped(CurrentShop::class);
    }

    public function boot(): void
    {
        // Livewire re-runs these on every component update, using the page's
        // original route, so clicks and form posts get the same shop context
        // and membership checks as the page load did.
        Livewire::addPersistentMiddleware([
            SetCurrentShop::class,
            EnsureShopMember::class,
        ]);

        Password::defaults(fn () => Password::min(8));

        // Short, stable names for what ledger rows refer to. Not enforced, so
        // other morph columns (roles) keep their class names.
        Relation::morphMap([
            'product' => Product::class,
            'stock_adjustment' => StockAdjustment::class,
            'account' => Account::class,
            'customer' => Customer::class,
            'supplier' => Supplier::class,
            'payment' => Payment::class,
            'transfer' => Transfer::class,
            'expense' => Expense::class,
            'purchase_bill' => PurchaseBill::class,
            'purchase_return' => PurchaseReturn::class,
            'sale' => Sale::class,
            'sale_return' => SaleReturn::class,
            'quotation' => Quotation::class,
            'sales_order' => SalesOrder::class,
            'shift' => Shift::class,
        ]);
    }
}
