<?php

namespace App\Support;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Super Admin "log in as" a shop user, for support.
 *
 * The admin stays signed in on the "admin" guard while the shop user is
 * signed in on the "web" guard of the same session. The session remembers
 * who started it, so the shop app can show a banner and the admin can
 * return to the portal. Both ends are recorded in the audit log.
 */
final class Impersonation
{
    private const SESSION_KEY = 'impersonation';

    /** @return array{admin_id: int, admin_name: string, user_id: int, shop_id: int, started_at: string}|null */
    public static function current(): ?array
    {
        return session()->get(self::SESSION_KEY);
    }

    public static function active(): bool
    {
        return self::current() !== null;
    }

    public static function start(Admin $admin, User $user): void
    {
        session()->put(self::SESSION_KEY, [
            'admin_id' => $admin->id,
            'admin_name' => $admin->name,
            'user_id' => $user->id,
            'shop_id' => $user->shop_id,
            'started_at' => now()->toIso8601String(),
        ]);

        Auth::guard('web')->login($user);
        session()->regenerate();
    }

    /** Ends the support session. Returns what was active, or null if nothing was. */
    public static function stop(): ?array
    {
        $current = self::current();

        // logoutCurrentDevice() leaves the shop user's "remember me" token alone,
        // so ending a support session doesn't sign them out of their own devices.
        Auth::guard('web')->logoutCurrentDevice();
        session()->forget(self::SESSION_KEY);

        return $current;
    }
}
