<?php

namespace App\Livewire\Admin\Auth;

use App\Models\Admin;
use App\Support\Audit;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::guest')]
#[Title('Super Admin sign in')]
class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function login(): void
    {
        $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = 'admin-login:'.Str::lower($this->email).'|'.request()->ip();
        $addressKey = 'login-address:'.request()->ip();

        foreach ([$key => config('bookdepot.login.max_attempts'), $addressKey => config('bookdepot.login.max_attempts_per_address')] as $limitKey => $max) {
            if (RateLimiter::tooManyAttempts($limitKey, $max)) {
                throw ValidationException::withMessages([
                    'email' => 'Too many attempts. Try again in '.RateLimiter::availableIn($limitKey).' seconds.',
                ]);
            }
        }

        if (! Auth::guard('admin')->attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($key, config('bookdepot.login.decay_seconds'));
            RateLimiter::hit($addressKey, config('bookdepot.login.decay_seconds'));
            $this->reset('password');

            if (RateLimiter::attempts($key) === (int) config('bookdepot.login.max_attempts')) {
                Audit::record('admin.locked_out', 'Super Admin sign-in paused after '.config('bookdepot.login.max_attempts').' wrong passwords for '.Str::lower($this->email), shop: null);
            }

            throw ValidationException::withMessages(['email' => 'These details don’t match a Super Admin account.']);
        }

        RateLimiter::clear($key);
        session()->regenerate();

        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $admin->forceFill(['last_login_at' => now()])->save();
        Audit::record('admin.signed_in', "{$admin->name} signed in to the Super Admin portal", $admin);

        // Only follow an "intended" URL inside the portal; full page load (different layout).
        $intended = (string) session()->pull('url.intended');
        $this->redirect(Str::startsWith($intended, route('admin.dashboard')) ? $intended : route('admin.dashboard'));
    }

    public function render(): View
    {
        return view('livewire.admin.auth.login');
    }
}
