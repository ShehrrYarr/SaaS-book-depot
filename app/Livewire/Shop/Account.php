<?php

namespace App\Livewire\Shop;

use App\Models\User;
use App\Support\Audit;
use App\Support\Impersonation;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** The signed-in staff member's own profile and password. */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('My account')]
class Account extends Component
{
    public string $name = '';

    public string $phone = '';

    public string $currentPassword = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $user = $this->user();
        $this->name = $user->name;
        $this->phone = (string) $user->phone;
    }

    public function saveProfile(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $this->user()->forceFill(['name' => trim($this->name), 'phone' => trim($this->phone) ?: null])->save();
        $this->dispatch('toast', message: 'Profile saved.');
    }

    public function changePassword(): void
    {
        if (Impersonation::active()) {
            $this->dispatch('toast', message: 'Passwords can’t be changed during a support session.', type: 'error');

            return;
        }

        $this->validate([
            'currentPassword' => ['required', 'current_password:web'],
            'password' => ['required', 'confirmed', 'different:currentPassword', Password::defaults()],
        ], [
            'currentPassword.current_password' => 'That isn’t your current password.',
        ], [
            'currentPassword' => 'current password',
            'password' => 'new password',
        ]);

        $user = $this->user();
        $user->forceFill(['password' => $this->password, 'remember_token' => Str::random(60)])->save();
        session()->regenerate();

        Audit::record('account.password_changed', "{$user->name} changed their password", $user);

        $this->reset('currentPassword', 'password', 'password_confirmation');
        $this->dispatch('toast', message: 'Password changed. Other devices will need to sign in again.');
    }

    private function user(): User
    {
        return Auth::guard('web')->user();
    }

    public function render(): View
    {
        return view('livewire.shop.account', [
            'user' => $this->user(),
            'supportSession' => Impersonation::active(),
        ]);
    }
}
