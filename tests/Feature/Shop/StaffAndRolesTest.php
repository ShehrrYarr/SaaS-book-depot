<?php

namespace Tests\Feature\Shop;

use App\Livewire\Shop\Roles\Form as RoleForm;
use App\Livewire\Shop\Staff\Index as StaffIndex;
use App\Models\Role;
use App\Models\User;
use App\Support\Permissions\DefaultRoles;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesShops;
use Tests\TestCase;

class StaffAndRolesTest extends TestCase
{
    use CreatesShops, RefreshDatabase;

    public function test_shop_admin_adds_a_cashier(): void
    {
        $shop = $this->createShop();
        CurrentShop::set($shop);
        $cashierRole = Role::query()->where('shop_id', $shop->id)->where('name', DefaultRoles::CASHIER)->firstOrFail();

        Livewire::actingAs($shop->primaryAdmin(), 'web')
            ->test(StaffIndex::class)
            ->call('create')
            ->set('name', 'Zara')
            ->set('email', 'zara@a.test')
            ->set('roleId', $cashierRole->id)
            ->call('save')
            ->assertHasNoErrors();

        $zara = User::query()->ofShop($shop)->where('email', 'zara@a.test')->firstOrFail();
        $this->assertTrue($zara->hasRole(DefaultRoles::CASHIER));
        $this->assertDatabaseHas('audit_logs', ['event' => 'staff.created', 'subject_id' => $zara->id]);
    }

    public function test_emails_only_need_to_be_unique_within_a_shop(): void
    {
        $a = $this->createShop();
        $b = $this->createShop();
        $this->addStaff($b, DefaultRoles::CASHIER, ['email' => 'shared@x.test']);
        CurrentShop::set($a);
        $roleId = Role::query()->where('shop_id', $a->id)->where('name', DefaultRoles::CASHIER)->value('id');

        $staff = Livewire::actingAs($a->primaryAdmin(), 'web')->test(StaffIndex::class);

        $staff->call('create')->set('name', 'Shared')->set('email', 'shared@x.test')->set('roleId', $roleId)
            ->call('save')->assertHasNoErrors();

        $staff->call('create')->set('name', 'Again')->set('email', 'shared@x.test')->set('roleId', $roleId)
            ->call('save')->assertHasErrors(['email' => 'unique']);
    }

    public function test_the_last_shop_admin_cannot_be_demoted_or_deactivated(): void
    {
        $shop = $this->createShop();
        $owner = $shop->primaryAdmin();
        $second = $this->addStaff($shop, DefaultRoles::SHOP_ADMIN);
        CurrentShop::set($shop);
        $cashierRoleId = Role::query()->where('shop_id', $shop->id)->where('name', DefaultRoles::CASHIER)->value('id');

        $staff = Livewire::actingAs($owner, 'web')->test(StaffIndex::class);

        // With two admins, the second one can be deactivated…
        $staff->call('toggleActive', $second->id)->assertHasNoErrors();
        $this->assertFalse($second->fresh()->is_active);

        // …but the owner can't deactivate or demote themself.
        $staff->call('toggleActive', $owner->id)->assertHasErrors('staff');
        $staff->call('edit', $owner->id)->set('roleId', $cashierRoleId)->call('save')->assertHasErrors('roleId');
        $this->assertTrue($owner->fresh()->is_active);
        $this->assertTrue($owner->fresh()->hasRole(DefaultRoles::SHOP_ADMIN));
    }

    public function test_custom_roles_get_exactly_the_ticked_permissions(): void
    {
        $shop = $this->createShop();
        CurrentShop::set($shop);

        Livewire::actingAs($shop->primaryAdmin(), 'web')
            ->test(RoleForm::class)
            ->set('name', 'Senior Cashier')
            ->set('maxDiscount', '15')
            ->set('permissions', ['pos.access', 'pos.discount', 'sales.void'])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('shop.roles.index'));

        $role = Role::query()->where('shop_id', $shop->id)->where('name', 'Senior Cashier')->firstOrFail();
        $this->assertEqualsCanonicalizing(['pos.access', 'pos.discount', 'sales.void'], $role->permissions->pluck('name')->all());
        $this->assertSame('15.00', $role->max_discount_percent);
    }

    public function test_the_shop_admin_role_is_protected(): void
    {
        $shop = $this->createShop();
        CurrentShop::set($shop);
        $adminRole = Role::query()->where('shop_id', $shop->id)->where('name', DefaultRoles::SHOP_ADMIN)->firstOrFail();

        Livewire::actingAs($shop->primaryAdmin(), 'web')
            ->test(RoleForm::class, ['role' => $adminRole])
            ->set('permissions', ['pos.access'])
            ->call('save')
            ->assertForbidden();

        Livewire::actingAs($shop->primaryAdmin(), 'web')
            ->test(RoleForm::class)
            ->set('name', DefaultRoles::SHOP_ADMIN)
            ->call('save')
            ->assertHasErrors(['name']);
    }
}
