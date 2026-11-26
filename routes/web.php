<?php

use App\Http\Controllers\Admin\AdminLogoutController;
use App\Http\Controllers\Admin\StartImpersonationController;
use App\Http\Controllers\Shop\LeaveImpersonationController;
use App\Http\Controllers\Shop\ShopLogoutController;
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
| Local-only routes (Herozi demo pages, SPA playground) live in
| routes/dev.php and are loaded from bootstrap/app.php.
*/

Route::livewire('/', FindShop::class)->name('home');
Route::get('media/shops/{shop}/logo', ShopLogoController::class)->name('media.shop-logo');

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
    });
});

/*
| A shop's app (guard: web). The `shop` middleware makes {shop} the current
| shop before anything else runs; `shop.member` checks the signed-in user
| belongs to it and that it's active.
*/
Route::prefix('shop/{shop}')->name('shop.')->middleware('shop')->group(function () {
    Route::livewire('login', Shop\Auth\Login::class)->name('login');

    Route::middleware(['auth:web', 'shop.member'])->group(function () {
        Route::post('logout', ShopLogoutController::class)->name('logout');
        Route::post('support/leave', LeaveImpersonationController::class)->name('impersonation.leave');

        Route::livewire('/', Shop\Dashboard::class)->name('dashboard');
        Route::livewire('account', Shop\Account::class)->name('account');

        Route::livewire('staff', Shop\Staff\Index::class)->middleware('can:users.manage')->name('staff.index');

        Route::middleware('can:roles.manage')->group(function () {
            Route::livewire('roles', Shop\Roles\Index::class)->name('roles.index');
            Route::livewire('roles/create', Shop\Roles\Form::class)->name('roles.create');
            Route::livewire('roles/{role}/edit', Shop\Roles\Form::class)->name('roles.edit');
        });

        Route::livewire('settings', Shop\Settings::class)->middleware('can:settings.manage')->name('settings');
    });
});
