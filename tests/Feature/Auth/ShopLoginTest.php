<?php

namespace Tests\Feature\Auth;

use App\Enums\ShopStatus;
use App\Livewire\Shop\Auth\Login;
use App\Support\Permissions\DefaultRoles;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesShops;
use Tests\TestCase;

class ShopLoginTest extends TestCase
{
    use CreatesShops, RefreshDatabase;

    public function test_staff_sign_in_on_their_own_shops_page(): void
    {
        $shop = $this->createShop(adminEmail: 'owner@a.test');
        CurrentShop::set($shop);

        Livewire::test(Login::class, ['shop' => $shop])
            ->set('email', 'owner@a.test')
            ->set('password', 'password')
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('shop.dashboard', ['shop' => $shop]));

        $this->assertAuthenticatedAs($shop->primaryAdmin(), 'web');
    }

    public function test_another_shops_credentials_are_refused(): void
    {
        $a = $this->createShop(adminEmail: 'owner@a.test');
        $this->createShop(adminEmail: 'owner@b.test');
        CurrentShop::set($a);

        Livewire::test(Login::class, ['shop' => $a])
            ->set('email', 'owner@b.test')
            ->set('password', 'password')
            ->call('login')
            ->assertHasErrors('email');

        $this->assertGuest('web');
    }

    public function test_the_same_email_can_have_separate_accounts_in_two_shops(): void
    {
        $a = $this->createShop(adminEmail: 'same@person.test', password: 'password-for-a');
        $b = $this->createShop(adminEmail: 'same@person.test', password: 'password-for-b');

        CurrentShop::set($a);
        Livewire::test(Login::class, ['shop' => $a])
            ->set('email', 'same@person.test')->set('password', 'password-for-b')
            ->call('login')
            ->assertHasErrors('email');

        Livewire::test(Login::class, ['shop' => $a])
            ->set('email', 'same@person.test')->set('password', 'password-for-a')
            ->call('login')
            ->assertHasNoErrors();

        $this->assertSame($a->id, auth('web')->user()->shop_id);
        $this->assertNotSame($a->primaryAdmin()->id, $b->primaryAdmin()->id);
    }

    public function test_deactivated_staff_cannot_sign_in(): void
    {
        $shop = $this->createShop();
        $this->addStaff($shop, DefaultRoles::CASHIER, ['email' => 'gone@a.test', 'is_active' => false]);
        CurrentShop::set($shop);

        Livewire::test(Login::class, ['shop' => $shop])
            ->set('email', 'gone@a.test')->set('password', 'password')
            ->call('login')
            ->assertHasErrors('email');

        $this->assertGuest('web');
    }

    public function test_a_suspended_shops_login_page_explains_and_refuses(): void
    {
        $shop = $this->createShop(['status' => ShopStatus::Suspended], adminEmail: 'owner@a.test');

        $this->get($shop->loginUrl())->assertOk()->assertSee('This shop is suspended');

        CurrentShop::set($shop);
        Livewire::test(Login::class, ['shop' => $shop])
            ->set('email', 'owner@a.test')->set('password', 'password')
            ->call('login');

        $this->assertGuest('web');
    }

    public function test_repeated_failures_are_throttled(): void
    {
        $shop = $this->createShop(adminEmail: 'owner@a.test');
        CurrentShop::set($shop);
        $login = Livewire::test(Login::class, ['shop' => $shop])->set('email', 'owner@a.test');

        foreach (range(1, config('bookdepot.login.max_attempts')) as $attempt) {
            $login->set('password', 'wrong-'.$attempt)->call('login');
        }

        $login->set('password', 'password')->call('login')->assertHasErrors('email');
        $this->assertGuest('web');
    }

    public function test_unknown_shop_codes_return_not_found(): void
    {
        $this->get('/shop/no-such-shop/login')->assertNotFound();
    }
}
