<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use App\Models\User;
use App\Support\Audit;
use App\Support\Demo;
use App\Support\Impersonation;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Demo site only: /try/cashier and the like sign the visitor in to the demo
 * shop as that role's staff member, with no password. A 404 everywhere else.
 */
class DemoSignInController extends Controller
{
    public function __invoke(Request $request, string $role): RedirectResponse
    {
        abort_unless(Demo::enabled() && isset(Demo::ROLES[$role]), 404);

        $shop = Shop::query()->where('slug', config('bookdepot.demo.shop'))->first();
        abort_unless($shop?->isAccessible(), 404);

        return CurrentShop::runAs($shop, function () use ($request, $shop, $role) {
            $user = User::query()->ofShop($shop)
                ->where('is_active', true)
                ->role(Demo::ROLES[$role])
                ->orderBy('id')
                ->first();
            abort_unless($user, 404);

            if (Impersonation::active()) {
                Impersonation::stop();
            }

            Auth::guard('web')->login($user);
            $request->session()->regenerate();
            $user->forceFill(['last_login_at' => now()])->save();
            Audit::record('auth.signed_in', "A demo visitor signed in as {$user->name} (".Demo::ROLES[$role].')', $user, ['demo' => true]);

            return redirect()->route('shop.dashboard', $shop);
        });
    }
}
