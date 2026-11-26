<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Support\Audit;
use App\Support\Impersonation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Ends a Super Admin support session and returns to the shop's page in the portal. */
class LeaveImpersonationController extends Controller
{
    public function __invoke(Request $request, Shop $shop): RedirectResponse
    {
        $user = Auth::guard('web')->user();
        $session = Impersonation::stop();

        if ($session && $user) {
            Audit::record('impersonation.ended', "Ended the support session as {$user->name}", $user, [
                'started_at' => $session['started_at'],
            ], $shop);
        }

        $request->session()->regenerateToken();

        return redirect()->route('admin.shops.show', ['shop' => $shop])
            ->with('toast', ['message' => 'Support session ended.']);
    }
}
