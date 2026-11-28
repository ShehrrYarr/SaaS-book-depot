<?php

namespace App\Livewire\Admin\Shops;

use App\Enums\ShopStatus;
use App\Models\AuditLog;
use App\Models\Shop;
use App\Models\User;
use App\Services\Reports\PlatformActivity;
use App\Services\Shops\ShopLogo;
use App\Support\Audit;
use App\Support\Tenancy\CurrentShop;
use App\Support\Validation\ShopRules;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Super Admin view of one shop: details, subscription, staff access and recent activity. */
#[Layout('layouts::app', ['area' => 'admin'])]
class Show extends Component
{
    use WithFileUploads;

    public Shop $shop;

    // Details
    public string $name = '';

    public string $slug = '';

    public string $phone = '';

    public string $email = '';

    public string $city = '';

    public string $address = '';

    public string $ntn = '';

    public string $strn = '';

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $logo = null;

    // Subscription
    public string $status = '';

    public string $planName = '';

    public string $expiresAt = '';

    public string $suspensionReason = '';

    /** Shown once after a password reset: ['name' => …, 'email' => …, 'password' => …]. */
    public ?array $revealedPassword = null;

    public function mount(Shop $shop): void
    {
        $this->shop = $shop;
        $this->fillFromShop();
    }

    private function fillFromShop(): void
    {
        $shop = $this->shop;
        foreach (['name', 'slug', 'phone', 'email', 'city', 'address', 'ntn', 'strn'] as $field) {
            $this->{$field} = (string) $shop->{$field};
        }
        $this->status = $shop->status->value;
        $this->planName = (string) $shop->plan_name;
        $this->expiresAt = $shop->expires_at?->format('d/m/Y') ?? '';
        $this->suspensionReason = (string) $shop->suspension_reason;
    }

    public function saveDetails(): void
    {
        $this->validate(ShopRules::details($this->shop) + ShopRules::logo(), ShopRules::messages(), ShopRules::attributes());

        $blankToNull = fn (string $value) => trim($value) === '' ? null : trim($value);
        $oldSlug = $this->shop->slug;

        $this->shop->fill([
            'name' => trim($this->name),
            'slug' => $this->slug,
            'phone' => $blankToNull($this->phone),
            'email' => $blankToNull($this->email),
            'city' => $blankToNull($this->city),
            'address' => $blankToNull($this->address),
            'ntn' => $blankToNull($this->ntn),
            'strn' => $blankToNull($this->strn),
        ]);
        $changed = array_keys($this->shop->getDirty());
        $this->shop->save();

        if ($this->logo) {
            ShopLogo::replace($this->shop, $this->logo);
            $this->logo = null;
            $changed[] = 'logo';
        }

        if ($changed) {
            Audit::record('shop.updated', "Updated details of “{$this->shop->name}”", $this->shop, ['fields' => $changed], $this->shop);
        }

        if ($oldSlug !== $this->shop->slug) {
            session()->flash('toast', ['message' => 'Saved. The shop’s code and sign-in address have changed.']);
            $this->redirectRoute('admin.shops.show', ['shop' => $this->shop], navigate: true);

            return;
        }

        $this->dispatch('toast', message: 'Shop details saved.');
    }

    public function removeLogo(): void
    {
        ShopLogo::remove($this->shop);
        Audit::record('shop.updated', "Removed the logo of “{$this->shop->name}”", $this->shop, ['fields' => ['logo']], $this->shop);
        $this->dispatch('toast', message: 'Logo removed.');
    }

    public function saveSubscription(): void
    {
        $this->validate([
            'status' => ['required', Rule::in([ShopStatus::Trial->value, ShopStatus::Active->value])],
            'planName' => ['nullable', 'string', 'max:60'],
            'expiresAt' => ['nullable', 'date_format:d/m/Y'],
        ], attributes: ShopRules::attributes());

        $wasSuspended = $this->shop->status === ShopStatus::Suspended;
        $before = $this->subscriptionSnapshot();

        $this->shop->fill([
            'status' => $wasSuspended ? ShopStatus::Suspended : $this->status,
            'plan_name' => trim($this->planName) === '' ? null : trim($this->planName),
            'expires_at' => $this->expiresAt !== '' ? Carbon::createFromFormat('d/m/Y', $this->expiresAt)->toDateString() : null,
        ])->save();

        Audit::record('shop.subscription_changed', "Changed the subscription of “{$this->shop->name}”", $this->shop, [
            'before' => $before,
            'after' => $this->subscriptionSnapshot(),
        ], $this->shop);

        $this->fillFromShop();
        $this->dispatch('toast', message: 'Subscription saved.');
    }

    /** Extend access from the later of today and the current expiry date. */
    public function extend(string $period): void
    {
        $base = $this->shop->expires_at && $this->shop->expires_at->isFuture() ? $this->shop->expires_at->copy() : today();
        $newDate = match ($period) {
            '1m' => $base->addMonthNoOverflow(),
            '3m' => $base->addMonthsNoOverflow(3),
            '1y' => $base->addYear(),
            default => null,
        };

        if (! $newDate) {
            return;
        }

        $before = $this->shop->expires_at?->toDateString();
        $this->shop->forceFill(['expires_at' => $newDate->toDateString()])->save();

        Audit::record('shop.expiry_extended', "Extended “{$this->shop->name}” until {$newDate->format('j M Y')}", $this->shop, [
            'from' => $before,
            'to' => $newDate->toDateString(),
        ], $this->shop);

        $this->fillFromShop();
        $this->dispatch('toast', message: 'Access extended until '.$newDate->format('j M Y').'.');
    }

    public function suspend(): void
    {
        $this->validate(['suspensionReason' => ['nullable', 'string', 'max:255']], attributes: ['suspensionReason' => 'reason']);

        $this->shop->forceFill([
            'status' => ShopStatus::Suspended,
            'suspended_at' => now(),
            'suspension_reason' => trim($this->suspensionReason) ?: null,
        ])->save();

        Audit::record('shop.suspended', "Suspended “{$this->shop->name}”", $this->shop, [
            'reason' => $this->shop->suspension_reason,
        ], $this->shop);

        $this->fillFromShop();
        $this->dispatch('toast', message: 'Shop suspended. Its staff are signed out on their next click.', type: 'warning');
    }

    public function reactivate(): void
    {
        $this->shop->forceFill([
            'status' => ShopStatus::Active,
            'suspended_at' => null,
            'suspension_reason' => null,
        ])->save();

        Audit::record('shop.reactivated', "Reactivated “{$this->shop->name}”", $this->shop, [], $this->shop);

        $this->fillFromShop();
        $this->dispatch('toast', message: $this->shop->isExpired()
            ? 'Reactivated, but its access date has passed: extend it so staff can sign in.'
            : 'Shop reactivated.', type: $this->shop->isExpired() ? 'warning' : 'success');
    }

    public function resetPassword(int $userId): void
    {
        /** @var User $user */
        $user = $this->shop->users()->whereKey($userId)->firstOrFail();
        $password = Str::password(12, symbols: false);

        $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();

        Audit::record('staff.password_reset', "Reset the password of {$user->name}", $user, ['by' => 'super_admin'], $this->shop);

        $this->revealedPassword = ['name' => $user->name, 'email' => $user->email, 'password' => $password];
    }

    public function dismissPassword(): void
    {
        $this->revealedPassword = null;
    }

    /** @return array<string, ?string> */
    private function subscriptionSnapshot(): array
    {
        return [
            'status' => $this->shop->status->value,
            'plan' => $this->shop->plan_name,
            'expires_at' => $this->shop->expires_at?->toDateString(),
        ];
    }

    public function render(): View
    {
        // Roles are per shop, so load them in this shop's permission context.
        $staff = CurrentShop::runAs($this->shop, fn () => $this->shop->users()->with('roles')->orderBy('name')->get());

        return view('livewire.admin.shops.show', [
            'staff' => $staff,
            'activity' => AuditLog::query()->forPlatform()->where('shop_id', $this->shop->id)->latest('id')->limit(12)->get(),
            'usage' => app(PlatformActivity::class)->forShop($this->shop),
            'newCredentials' => session('new_admin_credentials'),
            'plans' => config('bookdepot.plans'),
        ])->title($this->shop->name);
    }
}
