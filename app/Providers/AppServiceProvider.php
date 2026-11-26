<?php

namespace App\Providers;

use App\Http\Middleware\EnsureShopMember;
use App\Http\Middleware\SetCurrentShop;
use App\Support\Tenancy\CurrentShop;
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
    }
}
