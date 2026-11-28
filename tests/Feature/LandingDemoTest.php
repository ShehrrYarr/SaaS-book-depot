<?php

namespace Tests\Feature;

use App\Enums\ShopStatus;
use App\Livewire\Shop\Account;
use App\Livewire\Shop\Settings;
use App\Livewire\Shop\Staff\Index as StaffIndex;
use App\Models\AuditLog;
use App\Support\Permissions\DefaultRoles;
use App\Support\Tenancy\CurrentShop;
use Database\Seeders\DemoSalesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\Concerns\CreatesShops;
use Tests\TestCase;

/** The public landing page and the demo site (one-click sign-in, what's turned off, the nightly rebuild). */
class LandingDemoTest extends TestCase
{
    use CreatesShops, RefreshDatabase;

    public function test_the_landing_page_describes_the_roles_and_offers_whatsapp(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Your whole book depot, on one screen.')
            ->assertSeeInOrder([DefaultRoles::SHOP_ADMIN, DefaultRoles::CASHIER, DefaultRoles::INVENTORY_MANAGER])
            ->assertSee('https://wa.me/923120883979?text=', false)
            ->assertSee(route('find-shop'), false)
            // No demo site set up: no "Try as" buttons, a demo on request instead.
            ->assertDontSee('Try as Cashier')
            ->assertSee('Ask us for a demo on WhatsApp');
    }

    public function test_try_buttons_go_to_the_demo_site(): void
    {
        config(['bookdepot.demo.url' => 'https://demo.bookdepot.test/']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Try as Cashier')
            ->assertSee('https://demo.bookdepot.test/try/shop-admin', false)
            ->assertSee('https://demo.bookdepot.test/try/cashier', false)
            ->assertSee('https://demo.bookdepot.test/try/inventory-manager', false);
    }

    public function test_find_your_shop_is_at_login(): void
    {
        $this->get('/login')->assertOk()->assertSee('Find your shop');
    }

    public function test_one_click_sign_in_works_only_on_the_demo_site(): void
    {
        $shop = $this->createShop(['slug' => 'al-noor']);
        $cashier = $this->addStaff($shop, DefaultRoles::CASHIER);

        $this->get('/try/cashier')->assertNotFound();

        config(['bookdepot.demo.enabled' => true]);

        $this->get('/try/accountant')->assertNotFound();
        $this->get('/try/cashier')->assertRedirect(route('shop.dashboard', ['shop' => $shop]));
        $this->assertAuthenticatedAs($cashier, 'web');
        $this->assertTrue(AuditLog::query()->where('shop_id', $shop->id)->where('event', 'auth.signed_in')
            ->where('actor_id', $cashier->id)->where('description', 'like', 'A demo visitor%')->exists());

        $this->get('/try/shop-admin')->assertRedirect(route('shop.dashboard', ['shop' => $shop]));
        $this->assertAuthenticatedAs($shop->primaryAdmin(), 'web');

        // A demo shop that's suspended can't be tried.
        $shop->update(['status' => ShopStatus::Suspended]);
        $this->get('/try/cashier')->assertNotFound();
    }

    public function test_the_demo_turns_off_changes_that_would_lock_other_visitors_out(): void
    {
        config(['bookdepot.demo.enabled' => true]);
        $shop = $this->createShop(['slug' => 'al-noor']);
        $owner = $shop->primaryAdmin();
        $cashier = $this->addStaff($shop, DefaultRoles::CASHIER);
        CurrentShop::set($shop);

        Livewire::actingAs($owner, 'web')->test(Account::class)
            ->set('currentPassword', 'password')->set('password', 'locked-out-123')->set('password_confirmation', 'locked-out-123')
            ->call('changePassword')
            ->assertDispatched('toast');
        $this->assertTrue(Hash::check('password', $owner->fresh()->password));

        Livewire::actingAs($owner, 'web')->test(StaffIndex::class)
            ->call('toggleActive', $cashier->id)
            ->call('startReset', $cashier->id)->assertSet('resettingId', null)
            ->call('create')->assertSet('showForm', false);
        $this->assertTrue($cashier->fresh()->is_active);

        Livewire::actingAs($owner, 'web')->test(Settings::class)->set('name', 'Renamed by a visitor')->call('save');
        $this->assertNotSame('Renamed by a visitor', $shop->fresh()->name);

        // Every page says it's the demo, and gives the approval PIN to staff who'll need it.
        $this->actingAs($cashier, 'web')->get(route('shop.dashboard', ['shop' => $shop]))
            ->assertSee('This is the '.config('app.name').' demo.')
            ->assertSee(DemoSalesSeeder::OWNER_PIN);

        // On a real site the same actions work.
        config(['bookdepot.demo.enabled' => false]);
        Livewire::actingAs($owner, 'web')->test(StaffIndex::class)->call('toggleActive', $cashier->id);
        $this->assertFalse($cashier->fresh()->is_active);
        $this->actingAs($owner, 'web')->get(route('shop.dashboard', ['shop' => $shop]))
            ->assertDontSee('This is the '.config('app.name').' demo.');
    }

    public function test_the_nightly_rebuild_never_wipes_a_real_database(): void
    {
        $this->createShop(['slug' => 'al-noor']);

        $this->artisan('bookdepot:demo-reset', ['--force' => true])
            ->expectsOutputToContain('Demo mode is off')
            ->assertFailed();

        config(['bookdepot.demo.enabled' => true]);
        $this->createShop(['slug' => 'real-customer']);

        $this->artisan('bookdepot:demo-reset', ['--force' => true])
            ->expectsOutputToContain('real-customer')
            ->assertFailed();

        $this->assertDatabaseHas('shops', ['slug' => 'real-customer']);
        $this->assertDatabaseHas('shops', ['slug' => 'al-noor']);
    }
}
