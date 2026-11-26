<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Support\Impersonation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ShopLogoutController extends Controller
{
    public function __invoke(Request $request, Shop $shop): RedirectResponse
    {
        if (Impersonation::active()) {
            return app(LeaveImpersonationController::class)($request, $shop);
        }

        Auth::guard('web')->logout();

        // Keep the session if a Super Admin is also signed in on this browser.
        if (! Auth::guard('admin')->check()) {
            $request->session()->invalidate();
        }
        $request->session()->regenerateToken();

        return redirect()->to($shop->loginUrl())->with('login_notice', 'signed-out');
    }
}
