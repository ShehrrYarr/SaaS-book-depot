<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Support\Audit;
use App\Support\Impersonation;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Super Admin signs in as a shop's staff member (the first Shop Admin by default) for support. */
class StartImpersonationController extends Controller
{
    public function __invoke(Request $request, Shop $shop): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        $userId = $request->integer('user_id');

        $user = $userId
            ? $shop->users()->whereKey($userId)->first()
            : $shop->primaryAdmin();

        if (! $user) {
            return back()->with('toast', ['type' => 'error', 'message' => 'This shop has no staff account to sign in as.']);
        }

        if (! $user->is_active) {
            return back()->with('toast', ['type' => 'error', 'message' => "{$user->name}’s account is deactivated."]);
        }

        Impersonation::stop();
        Impersonation::start($admin, $user);

        CurrentShop::runAs($shop, fn () => Audit::record(
            'impersonation.started',
            "Started a support session as {$user->name}",
            $user,
            ['user_email' => $user->email],
            $shop,
        ));

        return redirect()->route('shop.dashboard', ['shop' => $shop]);
    }
}
