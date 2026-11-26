<?php

namespace App\Http\Middleware;

use App\Models\Shop;
use App\Support\Tenancy\CurrentShop;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the {shop} slug in /shop/{shop}/… and makes it the current shop
 * for the rest of the request (tenant scopes, permission team, route URLs).
 *
 * Runs before authentication (see bootstrap/app.php) and again on every
 * Livewire update (persistent middleware).
 */
class SetCurrentShop
{
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $parameter = $route?->parameter('shop');

        if ($parameter === null) {
            return $next($request);
        }

        $shop = $parameter instanceof Shop
            ? $parameter
            : Shop::query()->where('slug', $parameter)->first();

        abort_if($shop === null, 404);

        $route->setParameter('shop', $shop);
        CurrentShop::set($shop); // also shares $currentShop with views

        return $next($request);
    }
}
