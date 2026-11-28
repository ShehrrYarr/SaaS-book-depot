<?php

namespace App\Livewire\Shop;

use App\Models\User;
use App\Services\Sales\PinApprovals;
use App\Support\Audit;
use App\Support\Demo;
use App\Support\Impersonation;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The signed-in staff member's own profile, password and approval PIN (the
 * PIN lets them approve, at a till, what a cashier's role doesn't allow).
 */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('My account')]
class Account extends Component
{
    public string $name = '';

    public string $phone = '';

    public string $currentPassword = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $pin = '';

    public string $pin_confirmation = '';

    public function mount(): void
    {
        $user = $this->user();
        $this->name = $user->name;
        $this->phone = (string) $user->phone;
    }

    public function saveProfile(): void
    {
        if (Demo::refuses($this)) {
            return;
        }

        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $this->user()->forceFill(['name' => trim($this->name), 'phone' => trim($this->phone) ?: null])->save();
        $this->dispatch('toast', message: 'Profile saved.');
    }

    public function changePassword(): void
    {
        if (Demo::refuses($this)) {
            return;
        }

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

    public function savePin(PinApprovals $pins): void
    {
        if (Demo::refuses($this)) {
            return;
        }

        if (Impersonation::active()) {
            $this->dispatch('toast', message: 'PINs can’t be changed during a support session.', type: 'error');

            return;
        }

        $this->validate([
            'pin' => ['required', 'digits_between:'.PinApprovals::MIN_LENGTH.','.PinApprovals::MAX_LENGTH, 'confirmed'],
        ], ['pin.digits_between' => 'Use '.PinApprovals::MIN_LENGTH.' to '.PinApprovals::MAX_LENGTH.' digits.'], ['pin' => 'PIN']);

        $user = $this->user();
        if ($pins->takenByAnother($this->pin, $user)) {
            $this->addError('pin', 'Choose a different PIN.');

            return;
        }

        $user->forceFill(['pin' => $this->pin])->save();
        Audit::record('account.pin_set', "{$user->name} set their approval PIN", $user);

        $this->reset('pin', 'pin_confirmation');
        $this->dispatch('toast', message: 'PIN saved.');
    }

    public function removePin(): void
    {
        if (Demo::refuses($this)) {
            return;
        }

        $user = $this->user();
        $user->forceFill(['pin' => null])->save();
        Audit::record('account.pin_removed', "{$user->name} removed their approval PIN", $user);
        $this->dispatch('toast', message: 'PIN removed.');
    }

    private function user(): User
    {
        return Auth::guard('web')->user();
    }

    public function render(): View
    {
        $user = $this->user();

        return view('livewire.shop.account', [
            'user' => $user,
            'supportSession' => Impersonation::active(),
            'hasPin' => $user->pin !== null,
            'canApprove' => $user->canAny(['pos.override-price', 'pos.discount', 'pos.credit-sale', 'sales.returns']),
        ]);
    }
}
