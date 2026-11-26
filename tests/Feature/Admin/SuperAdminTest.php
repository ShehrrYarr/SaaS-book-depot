<?php

namespace Tests\Feature\Admin;

use App\Enums\ShopStatus;
use App\Livewire\Admin\Shops\Create;
use App\Livewire\Admin\Shops\Show;
use App\Models\Admin;
use App\Models\Shop;
use App\Support\Permissions\DefaultRoles;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesShops;
use Tests\TestCase;

class SuperAdminTest extends TestCase
{
    use CreatesShops, RefreshDatabase;

    public function test_the_portal_needs_a_super_admin(): void
    {
        $shop = $this->createShop();

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->actingAs($shop->primaryAdmin(), 'web')->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_super_admins_can_open_every_portal_page(): void
    {
        $shop = $this->createShop();
        $this->actingAs(Admin::factory()->create(), 'admin');

        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Platform dashboard');
        $this->get(route('admin.shops.index'))->assertOk()->assertSee($shop->name);
        $this->get(route('admin.shops.create'))->assertOk();
        $this->get(route('admin.shops.show', $shop))->assertOk()->assertSee('Staff accounts');
    }

    public function test_creating_a_shop_provisions_it_with_a_shop_admin(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');

        Livewire::test(Create::class)
            ->set('name', 'Noor Stationers')
            ->assertSet('slug', 'noor-stationers')
            ->set('city', 'Multan')
            ->set('adminName', 'Ayesha')
            ->set('adminEmail', 'Ayesha@Noor.test')
            ->set('adminPassword', 'secret-pass-123')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect();

        $shop = Shop::query()->where('slug', 'noor-stationers')->firstOrFail();
        $admin = $shop->primaryAdmin();

        $this->assertSame(ShopStatus::Trial, $shop->status);
        $this->assertSame('ayesha@noor.test', $admin->email);
        $this->assertSame(1, $shop->locations()->count());
        $this->assertSame(3, $shop->roles()->count());
        $this->assertDatabaseHas('audit_logs', ['event' => 'shop.created', 'shop_id' => $shop->id, 'actor_type' => 'admin']);
    }

    public function test_shop_codes_must_be_unique_and_well_formed(): void
    {
        $existing = $this->createShop();
        $this->actingAs(Admin::factory()->create(), 'admin');

        Livewire::test(Create::class)
            ->set('name', 'Copy')->set('slug', $existing->slug)
            ->set('adminName', 'X')->set('adminEmail', 'x@x.test')
            ->call('save')
            ->assertHasErrors(['slug' => 'unique']);
    }

    public function test_suspending_and_reactivating_a_shop_is_recorded(): void
    {
        $shop = $this->createShop();
        $this->actingAs(Admin::factory()->create(), 'admin');

        Livewire::test(Show::class, ['shop' => $shop])
            ->set('suspensionReason', 'Unpaid invoice')
            ->call('suspend');
        $this->assertSame(ShopStatus::Suspended, $shop->fresh()->status);

        Livewire::test(Show::class, ['shop' => $shop->fresh()])->call('reactivate');
        $this->assertSame(ShopStatus::Active, $shop->fresh()->status);

        $this->assertDatabaseHas('audit_logs', ['event' => 'shop.suspended', 'shop_id' => $shop->id]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'shop.reactivated', 'shop_id' => $shop->id]);
    }

    public function test_extending_access_counts_from_the_current_expiry(): void
    {
        $shop = $this->createShop(['expires_at' => now()->addDays(10)->toDateString()]);
        $this->actingAs(Admin::factory()->create(), 'admin');

        Livewire::test(Show::class, ['shop' => $shop])->call('extend', '1m');

        $this->assertSame(now()->addDays(10)->addMonthNoOverflow()->toDateString(), $shop->fresh()->expires_at->toDateString());
    }

    public function test_super_admin_can_reset_a_staff_password(): void
    {
        $shop = $this->createShop();
        $cashier = $this->addStaff($shop, DefaultRoles::CASHIER);
        $this->actingAs(Admin::factory()->create(), 'admin');

        $component = Livewire::test(Show::class, ['shop' => $shop])->call('resetPassword', $cashier->id);

        $newPassword = $component->get('revealedPassword')['password'];
        $this->assertTrue(password_verify($newPassword, $cashier->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['event' => 'staff.password_reset', 'subject_id' => $cashier->id]);
    }

    public function test_support_session_start_banner_and_return_are_audited(): void
    {
        $shop = $this->createShop();
        $admin = Admin::factory()->create(['name' => 'Platform Admin']);
        $this->actingAs($admin, 'admin');

        $this->post(route('admin.shops.impersonate', $shop))->assertRedirect(route('shop.dashboard', ['shop' => $shop]));
        $this->assertAuthenticatedAs($shop->primaryAdmin(), 'web');

        $this->get(route('shop.dashboard', ['shop' => $shop]))->assertOk()->assertSee('Support session');

        CurrentShop::forget();
        $this->post(route('shop.impersonation.leave', ['shop' => $shop]))->assertRedirect(route('admin.shops.show', $shop));

        $this->assertGuest('web');
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertDatabaseHas('audit_logs', ['event' => 'impersonation.started', 'shop_id' => $shop->id, 'actor_type' => 'admin']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'impersonation.ended', 'shop_id' => $shop->id]);
    }

    public function test_support_sessions_can_enter_a_suspended_shop(): void
    {
        $shop = $this->createShop(['status' => ShopStatus::Suspended]);
        $this->actingAs(Admin::factory()->create(), 'admin');

        $this->post(route('admin.shops.impersonate', $shop));

        $this->get(route('shop.dashboard', ['shop' => $shop]))->assertOk()->assertSee('suspended');
    }
}
