<?php

namespace Tests\Feature\Tenancy;

use App\Enums\ShopStatus;
use App\Exceptions\MissingShopContext;
use App\Models\Location;
use App\Models\Role;
use App\Services\Shops\ShopProvisioner;
use App\Support\Permissions\DefaultRoles;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\Concerns\CreatesShops;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use CreatesShops, RefreshDatabase;

    public function test_tenant_queries_fail_without_a_current_shop(): void
    {
        $this->createShop();

        $this->expectException(MissingShopContext::class);
        Location::query()->count();
    }

    public function test_tenant_queries_only_see_the_current_shops_rows(): void
    {
        $a = $this->createShop();
        $b = $this->createShop();
        CurrentShop::runAs($b, fn () => Location::create(['name' => 'Warehouse']));

        $this->assertSame(['Main'], CurrentShop::runAs($a, fn () => Location::query()->pluck('name')->all()));
        $this->assertSame(2, CurrentShop::runAs($b, fn () => Location::query()->count()));
    }

    public function test_records_cannot_be_created_for_or_moved_to_another_shop(): void
    {
        $a = $this->createShop();
        $b = $this->createShop();

        CurrentShop::runAs($a, function () use ($b) {
            try {
                Location::create(['name' => 'Sneaky', 'shop_id' => $b->id]);
                $this->fail('Creating a record for another shop should be refused.');
            } catch (LogicException) {
                // expected
            }

            $this->expectException(LogicException::class);
            Location::query()->first()->update(['shop_id' => $b->id]);
        });
    }

    public function test_roles_and_permissions_are_per_shop(): void
    {
        $a = $this->createShop(adminEmail: 'owner@a.test');
        $b = $this->createShop(adminEmail: 'owner@b.test');
        $adminOfA = $a->primaryAdmin();

        CurrentShop::runAs($a, fn () => $this->assertTrue($adminOfA->fresh()->can('users.manage')));
        CurrentShop::runAs($b, function () use ($adminOfA) {
            $this->assertFalse($adminOfA->fresh()->can('users.manage'));
            $this->assertCount(0, $adminOfA->fresh()->roles);
        });

        $this->assertSame(3, $a->roles()->count());
        $this->assertSame(3, $b->roles()->count());
    }

    public function test_staff_cannot_open_another_shops_app(): void
    {
        $a = $this->createShop(adminEmail: 'owner@a.test');
        $b = $this->createShop(adminEmail: 'owner@b.test');

        $this->actingAs($a->primaryAdmin(), 'web')
            ->get(route('shop.dashboard', ['shop' => $b]))
            ->assertRedirect($b->loginUrl());
    }

    public function test_a_suspended_shops_staff_are_signed_out(): void
    {
        $shop = $this->createShop();
        $user = $shop->primaryAdmin();

        $this->actingAs($user, 'web')->get(route('shop.dashboard', ['shop' => $shop]))->assertOk();

        $shop->update(['status' => ShopStatus::Suspended]);

        $this->get(route('shop.dashboard', ['shop' => $shop]))->assertRedirect($shop->loginUrl());
        $this->assertGuest('web');
    }

    public function test_an_expired_shop_blocks_its_staff(): void
    {
        $shop = $this->createShop(['expires_at' => now()->subDay()->toDateString()]);

        $this->actingAs($shop->primaryAdmin(), 'web')
            ->get(route('shop.dashboard', ['shop' => $shop]))
            ->assertRedirect($shop->loginUrl());
        $this->assertGuest('web');
    }

    public function test_a_shop_expiring_today_still_works(): void
    {
        $shop = $this->createShop(['expires_at' => today()->toDateString()]);

        $this->actingAs($shop->primaryAdmin(), 'web')
            ->get(route('shop.dashboard', ['shop' => $shop]))
            ->assertOk()
            ->assertSee('subscription ends');
    }

    public function test_deactivated_staff_are_signed_out(): void
    {
        $shop = $this->createShop();
        $cashier = $this->addStaff($shop, DefaultRoles::CASHIER, ['is_active' => false]);

        $this->actingAs($cashier, 'web')
            ->get(route('shop.dashboard', ['shop' => $shop]))
            ->assertRedirect($shop->loginUrl());
        $this->assertGuest('web');
    }

    public function test_pages_check_the_staff_members_permissions(): void
    {
        $shop = $this->createShop();
        $cashier = $this->addStaff($shop, DefaultRoles::CASHIER);

        $this->actingAs($cashier, 'web');
        $this->get(route('shop.dashboard', ['shop' => $shop]))->assertOk();
        $this->get(route('shop.staff.index', ['shop' => $shop]))->assertForbidden();
        $this->get(route('shop.roles.index', ['shop' => $shop]))->assertForbidden();
        $this->get(route('shop.settings', ['shop' => $shop]))->assertForbidden();
    }

    public function test_shop_admins_can_open_the_administration_pages(): void
    {
        $shop = $this->createShop();
        $this->actingAs($shop->primaryAdmin(), 'web');

        $this->get(route('shop.staff.index', ['shop' => $shop]))->assertOk()->assertSee('Owner');
        $this->get(route('shop.roles.index', ['shop' => $shop]))->assertOk()->assertSee('Inventory Manager');
        $this->get(route('shop.settings', ['shop' => $shop]))->assertOk();
        $this->get(route('shop.account', ['shop' => $shop]))->assertOk();
    }

    public function test_a_role_from_another_shop_cannot_be_opened(): void
    {
        $a = $this->createShop(adminEmail: 'owner@a.test');
        $b = $this->createShop(adminEmail: 'owner@b.test');
        $roleOfB = Role::query()->where('shop_id', $b->id)->where('name', DefaultRoles::CASHIER)->firstOrFail();

        $this->actingAs($a->primaryAdmin(), 'web')
            ->get(route('shop.roles.edit', ['shop' => $a, 'role' => $roleOfB->id]))
            ->assertNotFound();
    }

    public function test_provisioning_is_idempotent_and_keeps_customised_roles(): void
    {
        $shop = $this->createShop();
        $cashier = Role::query()->where('shop_id', $shop->id)->where('name', DefaultRoles::CASHIER)->firstOrFail();
        CurrentShop::runAs($shop, fn () => $cashier->syncPermissions(['pos.access']));

        app(ShopProvisioner::class)->provision($shop);
        app(ShopProvisioner::class)->provision($shop);

        $this->assertSame(3, $shop->roles()->count());
        $this->assertSame(1, $shop->locations()->count());
        $this->assertSame(['pos.access'], $cashier->fresh()->permissions->pluck('name')->all());
    }
}
