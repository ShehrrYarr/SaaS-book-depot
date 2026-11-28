<?php

namespace App\Livewire\Auth;

use App\Livewire\Shop\Auth\Login as ShopLogin;
use App\Models\Shop;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * "Find your shop" (/login): staff type their shop code to reach its login page. The last
 * shop used on this device is offered as a shortcut. Shops are never listed.
 */
#[Layout('layouts::guest')]
#[Title('Find your shop')]
class FindShop extends Component
{
    public string $code = '';

    /** @var array{name: string, city: ?string, login_url: string, logo: ?string, initials: string}|null */
    public ?array $recent = null;

    public function mount(): void
    {
        $slug = request()->cookie(ShopLogin::LAST_SHOP_COOKIE);

        if (is_string($slug) && $shop = Shop::query()->where('slug', $slug)->first()) {
            $this->recent = [
                'name' => $shop->name,
                'city' => $shop->city,
                'login_url' => $shop->loginUrl(),
                'logo' => $shop->logoUrl(),
                'initials' => $shop->initials(),
            ];
        }
    }

    public function find(): void
    {
        $this->validate(['code' => ['required', 'string', 'max:60']], attributes: ['code' => 'shop code']);

        $key = 'find-shop:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 20)) {
            $this->addError('code', 'Too many attempts. Please wait a minute and try again.');

            return;
        }
        RateLimiter::hit($key, 60);

        $shop = Shop::query()->where('slug', Str::slug($this->code))->first();

        if (! $shop) {
            $this->addError('code', 'No shop has that code. Check the code your shop admin gave you.');

            return;
        }

        // A full page load: the login page uses a different layout from this one.
        $this->redirect($shop->loginUrl());
    }

    public function render(): View
    {
        return view('livewire.auth.find-shop');
    }
}
