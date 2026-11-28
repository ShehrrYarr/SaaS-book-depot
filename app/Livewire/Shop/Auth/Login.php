<?php

namespace App\Livewire\Shop\Auth;

use App\Models\Shop;
use App\Models\User;
use App\Support\Audit;
use App\Support\Impersonation;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * A shop's own login page (/shop/{slug}/login), branded with its name and
 * logo. Credentials are only checked against this shop's staff, so an
 * account from another shop can never sign in here.
 */
#[Layout('layouts::guest')]
class Login extends Component
{
    public const LAST_SHOP_COOKIE = 'bookdepot_last_shop';

    public Shop $shop;

    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function mount(Shop $shop): void
    {
        $this->shop = $shop;

        $user = Auth::guard('web')->user();
        if ($user && $user->shop_id === $shop->id && $user->is_active && ($shop->isAccessible() || Impersonation::active())) {
            $this->redirect(route('shop.dashboard'));
        }
    }

    public function login(): void
    {
        abort_unless($this->shop->id === CurrentShop::id(), 404);

        if ($this->shop->blockedReason()) {
            return; // The page explains why; there's no form to submit.
        }

        $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = 'shop-login:'.$this->shop->id.'|'.Str::lower($this->email).'|'.request()->ip();
        // Guessing many accounts from one address is limited too.
        $addressKey = 'login-address:'.request()->ip();

        foreach ([$key => config('bookdepot.login.max_attempts'), $addressKey => config('bookdepot.login.max_attempts_per_address')] as $limitKey => $max) {
            if (RateLimiter::tooManyAttempts($limitKey, $max)) {
                throw ValidationException::withMessages([
                    'email' => 'Too many attempts. Try again in '.RateLimiter::availableIn($limitKey).' seconds.',
                ]);
            }
        }

        $user = User::query()->ofShop($this->shop)->where('email', $this->email)->first();

        if (! $user || ! Hash::check($this->password, $user->password)) {
            RateLimiter::hit($key, config('bookdepot.login.decay_seconds'));
            RateLimiter::hit($addressKey, config('bookdepot.login.decay_seconds'));
            $this->reset('password');

            if ($user && RateLimiter::attempts($key) === (int) config('bookdepot.login.max_attempts')) {
                Audit::record('auth.locked_out', "Sign-in paused after {$user->name}’s password was wrong ".config('bookdepot.login.max_attempts').' times', $user);
            }

            throw ValidationException::withMessages(['email' => 'These details don’t match an account at '.$this->shop->name.'.']);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages(['email' => 'This account has been deactivated. Ask your shop admin.']);
        }

        RateLimiter::clear($key);

        // A real sign-in replaces any Super Admin support session in this browser.
        if (Impersonation::active()) {
            Impersonation::stop();
        }

        Auth::guard('web')->login($user, $this->remember);
        session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        Audit::record('auth.signed_in', "{$user->name} signed in", $user);

        Cookie::queue(self::LAST_SHOP_COOKIE, $this->shop->slug, 60 * 24 * 180);

        $home = route('shop.dashboard');
        $intended = (string) session()->pull('url.intended');
        $this->redirect(Str::startsWith($intended, $home) ? $intended : $home);
    }

    /** Someone signed in to another shop on this browser chose to switch to this one. */
    public function signOutOtherShop(): void
    {
        Impersonation::stop();
        Auth::guard('web')->logout();
        session()->regenerateToken();
    }

    public function render(): View
    {
        $signedIn = Auth::guard('web')->user();

        return view('livewire.shop.auth.login', [
            'blockedReason' => $this->shop->blockedReason(),
            'notice' => session('login_notice'),
            'otherShop' => $signedIn && $signedIn->shop_id !== $this->shop->id ? $signedIn->shop : null,
            'support' => config('bookdepot.support'),
        ])->title('Sign in · '.$this->shop->name);
    }
}
