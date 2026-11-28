<?php

use App\Http\Middleware\EnsureShopMember;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetCurrentShop;
use App\Models\Shop;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // The SPA playground exists only on local machines.
            if (app()->environment('local')) {
                Route::middleware('web')->group(base_path('routes/dev.php'));
            }
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'shop' => SetCurrentShop::class,
            'shop.member' => EnsureShopMember::class,
        ]);

        $middleware->web(append: [SecurityHeaders::class]);

        // The shop must be known before authentication runs, so tenant
        // scopes and permission teams are in place when the user loads.
        $middleware->prependToPriorityList(AuthenticatesRequests::class, SetCurrentShop::class);

        // Where signed-out visitors go: the portal or the shop they were trying to reach.
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('admin', 'admin/*')) {
                return route('admin.login');
            }

            $shop = $request->route('shop');

            return $shop
                ? route('shop.login', ['shop' => $shop instanceof Shop ? $shop->slug : $shop])
                : route('find-shop');
        });

        // Only used by `guest:admin` on the Super Admin login page.
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
