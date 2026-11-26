<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\Impersonation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminLogoutController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        if ($session = Impersonation::stop()) {
            Audit::record('impersonation.ended', 'Support session ended by signing out of the portal', null, [
                'user_id' => $session['user_id'],
            ], $session['shop_id']);
        }

        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('toast', ['message' => 'You’ve signed out.']);
    }
}
