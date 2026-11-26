<?php

namespace App\Livewire\Admin\Auth;

use App\Models\Admin;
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

        if (RateLimiter::tooManyAttempts($key, config('bookdepot.login.max_attempts'))) {
            throw ValidationException::withMessages([
                'email' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        if (! Auth::guard('admin')->attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($key, config('bookdepot.login.decay_seconds'));
            $this->reset('password');

            throw ValidationException::withMessages(['email' => 'These details don’t match a Super Admin account.']);
        }

        RateLimiter::clear($key);
        session()->regenerate();

        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $admin->forceFill(['last_login_at' => now()])->save();

        // Only follow an "intended" URL inside the portal; full page load (different layout).
        $intended = (string) session()->pull('url.intended');
        $this->redirect(Str::startsWith($intended, route('admin.dashboard')) ? $intended : route('admin.dashboard'));
    }

    public function render(): View
    {
        return view('livewire.admin.auth.login');
    }
}
