<?php

namespace App\Http\Middleware;

use App\Support\Impersonation;
use App\Support\Tenancy\CurrentShop;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a request into a shop's app only if the signed-in user belongs to
 * that shop, is active, and the shop isn't suspended or expired. A Super
 * Admin support session may enter a suspended or expired shop.
 *
 * Runs on page loads and on every Livewire update (persistent middleware).
 */
class EnsureShopMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $shop = CurrentShop::getOrFail();
        $user = Auth::guard('web')->user();
        $supportSession = Impersonation::active();

        $problem = match (true) {
            $user === null => 'signed-out',
            $supportSession && ! Auth::guard('admin')->check() => 'support-ended',
            $user->shop_id !== $shop->id => 'other-shop',
            ! $user->is_active => 'deactivated',
            ! $supportSession && ! $shop->isAccessible() => $shop->blockedReason(),
            default => null,
        };

        if ($problem === null) {
            return $next($request);
        }

        if ($problem === 'support-ended') {
            Impersonation::stop();
        } elseif (in_array($problem, ['deactivated', 'suspended', 'expired'], true)) {
            Auth::guard('web')->logout();
        }

        // A Livewire update can't follow a redirect. A 401 makes spa.js reload
        // the page, which comes back through here as a normal request.
        if (Livewire::isLivewireRequest()) {
            abort(401);
        }

        return redirect()->guest($shop->loginUrl())->with('login_notice', $problem);
    }
}
