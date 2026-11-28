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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\DB;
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

        // Off a live server, loading a relation inside a loop (one query per
        // row) is an error, so it's caught while building. In production it's
        // allowed, so a missed case is slower rather than broken.
        Model::preventLazyLoading(! $this->app->isProduction());

        // `migrate:fresh`, `db:wipe` and the like refuse to run in production.
        DB::prohibitDestructiveCommands($this->app->isProduction());

        // Behind a load balancer or Cloudflare, TRUSTED_PROXIES lists its
        // addresses so HTTPS and visitors' IPs (login limits, the activity log)
        // are seen correctly. Not needed when Nginx runs on the same server.
        if ($proxies = config('bookdepot.trusted_proxies')) {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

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
