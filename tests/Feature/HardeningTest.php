<?php

namespace Tests\Feature;

use App\Livewire\Admin\Activity as AdminActivity;
use App\Livewire\Shop\Activity;
use App\Livewire\Shop\Auth\Login;
use App\Livewire\Shop\Roles\Form as RoleForm;
use App\Livewire\Shop\Roles\Index as RoleIndex;
use App\Livewire\Shop\Staff\Index as StaffIndex;
use App\Models\Admin;
use App\Models\Role;
use App\Models\User;
use App\Support\Audit;
use App\Support\Permissions\DefaultRoles;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Process;
use Livewire\Livewire;
use Tests\Concerns\CreatesShops;
use Tests\TestCase;

/** Phase 6: delegation limits, the activity log, sign-in auditing, headers, error pages and the operations commands. */
class HardeningTest extends TestCase
{
    use CreatesShops, RefreshDatabase;

    /** A "Supervisor" who manages staff and roles but isn't a Shop Admin. */
    private function supervisor($shop, array $extra = []): User
    {
        return CurrentShop::runAs($shop, function () use ($shop, $extra) {
            $role = Role::create(['name' => 'Supervisor', 'guard_name' => 'web', 'shop_id' => $shop->id, 'is_system' => false, 'max_discount_percent' => 10]);
            $role->syncPermissions(['users.manage', 'roles.manage', 'pos.access', 'pos.discount', 'products.view', ...$extra]);

            return $this->addStaff($shop, 'Supervisor');
        });
    }

    public function test_staff_managers_cannot_hand_out_or_reach_access_above_their_own(): void
    {
        $shop = $this->createShop();
        $owner = $shop->primaryAdmin();
        $supervisor = $this->supervisor($shop);
        $cashier = $this->addStaff($shop, DefaultRoles::CASHIER);
        CurrentShop::set($shop);
        $roleId = fn (string $name) => Role::query()->where('shop_id', $shop->id)->where('name', $name)->value('id');

        $staff = Livewire::actingAs($supervisor, 'web')->test(StaffIndex::class);

        // No new Shop Admins, and no roles holding permissions the supervisor lacks (Cashier can sell on credit).
        $staff->call('create')->set('name', 'Mole')->set('email', 'mole@x.test')->set('roleId', $roleId(DefaultRoles::SHOP_ADMIN))
            ->call('save')->assertHasErrors('roleId');
        $staff->call('create')->set('name', 'Mole')->set('email', 'mole@x.test')->set('roleId', $roleId(DefaultRoles::CASHIER))
            ->call('save')->assertHasErrors('roleId');
        $this->assertNull(User::query()->ofShop($shop)->where('email', 'mole@x.test')->first());

        // The owner's account is out of reach: no editing, no password reset, no deactivating.
        $staff->call('edit', $owner->id)->assertHasErrors();
        $staff->call('startReset', $owner->id)->assertHasErrors();
        $staff->set('resettingId', $owner->id)->set('newPassword', 'taken-over-123')->call('resetPassword')->assertHasErrors('newPassword');
        $staff->call('toggleActive', $owner->id)->assertHasErrors();
        $this->assertTrue(Hash::check('password', $owner->fresh()->password));
        $this->assertTrue($owner->fresh()->is_active);
        // A cashier's role has more than the supervisor's, so they're out of reach too.
        $staff->call('toggleActive', $cashier->id)->assertHasErrors();

        // The page shows only roles they may give, and locks the owner's row.
        $staff->assertSee('Shop Admin only');

        // A Shop Admin can do all of it.
        Livewire::actingAs($owner, 'web')->test(StaffIndex::class)
            ->call('create')->set('name', 'Second owner')->set('email', 'second@x.test')->set('roleId', $roleId(DefaultRoles::SHOP_ADMIN))
            ->call('save')->assertHasNoErrors();
    }

    public function test_role_managers_can_only_give_permissions_they_have(): void
    {
        $shop = $this->createShop();
        $supervisor = $this->supervisor($shop);
        CurrentShop::set($shop);

        // Adding a permission they don't have (or a higher discount limit) is refused, also for their own role.
        $own = Role::query()->where('shop_id', $shop->id)->where('name', 'Supervisor')->firstOrFail();
        Livewire::actingAs($supervisor, 'web')->test(RoleForm::class, ['role' => $own])
            ->assertSee('greyed out')
            ->set('permissions', ['users.manage', 'roles.manage', 'pos.access', 'pos.discount', 'products.view', 'reports.financial'])
            ->call('save')->assertHasErrors('permissions');
        $this->assertFalse($own->fresh()->hasPermissionTo('reports.financial'));

        Livewire::actingAs($supervisor, 'web')->test(RoleForm::class)
            ->set('name', 'Helper')->set('maxDiscount', '25')->set('permissions', ['pos.access', 'pos.discount'])
            ->call('save')->assertHasErrors('maxDiscount');

        // Within their own access it works.
        Livewire::actingAs($supervisor, 'web')->test(RoleForm::class)
            ->set('name', 'Helper')->set('maxDiscount', '5')->set('permissions', ['pos.access', 'pos.discount'])
            ->call('save')->assertHasNoErrors();

        // Roles above them are read-only and can't be deleted.
        $cashierRole = Role::query()->where('shop_id', $shop->id)->where('name', DefaultRoles::CASHIER)->firstOrFail();
        Livewire::actingAs($supervisor, 'web')->test(RoleForm::class, ['role' => $cashierRole])
            ->assertSee('only a Shop Admin can change it')
            ->call('save')->assertForbidden();
        Livewire::actingAs($supervisor, 'web')->test(RoleIndex::class)->call('delete', $cashierRole->id);
        $this->assertNotNull($cashierRole->fresh());
    }

    public function test_the_activity_log_shows_the_shops_own_entries_to_those_allowed(): void
    {
        $shop = $this->createShop();
        $other = $this->createShop();
        $cashier = $this->addStaff($shop, DefaultRoles::CASHIER, ['name' => 'Ali Cashier']);
        CurrentShop::runAs($shop, fn () => Audit::record('sale.discount', 'INV-00042: discount Rs. 500 on Rs. 4,000', null, ['discount' => '500.00', 'gross' => '4000.00']));
        CurrentShop::runAs($shop, fn () => Audit::record('role.updated', 'Updated the role “Cashier”', null, ['added' => ['sales.void'], 'removed' => []]));
        CurrentShop::runAs($other, fn () => Audit::record('sale.discount', 'OTHER SHOP discount', null));

        // Shop Admins have it; cashiers don't.
        $this->actingAs($shop->primaryAdmin(), 'web')->get(route('shop.activity', ['shop' => $shop]))
            ->assertOk()->assertSee('INV-00042: discount Rs. 500')->assertDontSee('OTHER SHOP');
        $this->actingAs($cashier, 'web')->get(route('shop.activity', ['shop' => $shop]))->assertForbidden();

        CurrentShop::set($shop);
        Livewire::actingAs($shop->primaryAdmin(), 'web')->test(Activity::class)
            ->set('kind', 'staff')->assertSee('Updated the role')->assertDontSee('INV-00042')
            ->set('kind', 'sales')->assertSee('INV-00042')->assertSee('Discount: 500.00')
            ->set('kind', '')->set('search', 'role')->assertDontSee('INV-00042');
    }

    public function test_sign_ins_and_lockouts_are_recorded(): void
    {
        $shop = $this->createShop(adminEmail: 'owner@a.test');
        CurrentShop::set($shop);

        foreach (range(1, config('bookdepot.login.max_attempts')) as $attempt) {
            Livewire::test(Login::class, ['shop' => $shop])->set('email', 'owner@a.test')->set('password', 'wrong')->call('login')->assertHasErrors('email');
        }
        $this->assertDatabaseHas('audit_logs', ['shop_id' => $shop->id, 'event' => 'auth.locked_out']);

        $this->travel(2)->minutes();
        Livewire::test(Login::class, ['shop' => $shop])->set('email', 'owner@a.test')->set('password', 'password')->call('login')->assertHasNoErrors();
        $this->assertDatabaseHas('audit_logs', ['shop_id' => $shop->id, 'event' => 'auth.signed_in', 'actor_id' => $shop->primaryAdmin()->id]);
    }

    public function test_the_super_admin_sees_platform_and_support_activity_but_not_shop_staffs_own(): void
    {
        $shop = $this->createShop();
        $admin = Admin::factory()->create(['name' => 'Platform Admin']);
        CurrentShop::runAs($shop, fn () => Audit::record('payment.received', 'RCT-00009: Rs. 12,000 from a school', null));
        $this->actingAs($admin, 'admin');
        $this->post(route('admin.shops.impersonate', $shop));
        CurrentShop::forget();

        $this->get(route('admin.activity'))->assertOk()
            ->assertSee('Started a support session')->assertDontSee('RCT-00009');
        $this->get(route('admin.activity', ['shop' => $shop->id]))->assertOk()->assertSee('Started a support session');
        $this->get(route('admin.shops.show', $shop))->assertOk()->assertSee('Started a support session')->assertDontSee('RCT-00009');
        Livewire::actingAs($admin, 'admin')->test(AdminActivity::class)->set('shop', 'platform')->assertDontSee('Started a support session');
    }

    public function test_pages_carry_security_headers_and_friendly_error_pages(): void
    {
        $this->get('/')->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $this->get('/no-such-page')->assertNotFound()->assertSee('Page not found')->assertSee('Find your shop');

        $shop = $this->createShop();
        $cashier = $this->addStaff($shop, DefaultRoles::CASHIER);
        $this->actingAs($cashier, 'web')->get(route('shop.staff.index', ['shop' => $shop]))
            ->assertForbidden()->assertSee('You can’t open this page');
    }

    public function test_create_admin_adds_a_super_admin_or_resets_one(): void
    {
        $this->artisan('bookdepot:create-admin')
            ->expectsQuestion('Email', 'Boss@Example.test')
            ->expectsQuestion('Name', 'The Boss')
            ->expectsQuestion('Password', 'a-long-password-1')
            ->expectsQuestion('Type it again', 'a-long-password-1')
            ->assertSuccessful();

        $admin = Admin::query()->where('email', 'boss@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('a-long-password-1', $admin->password));

        $this->artisan('bookdepot:create-admin', ['--email' => 'boss@example.test'])
            ->expectsConfirmation('The Boss is already a Super Admin. Set a new password for them?', 'yes')
            ->expectsQuestion('Password', 'another-password-2')
            ->expectsQuestion('Type it again', 'another-password-2')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('another-password-2', $admin->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['event' => 'admin.password_reset', 'subject_id' => $admin->id]);
    }

    public function test_backups_are_written_compressed_and_old_ones_removed(): void
    {
        $directory = storage_path('framework/testing/backups');
        File::deleteDirectory($directory);
        File::ensureDirectoryExists($directory);
        config(['bookdepot.backups.path' => $directory, 'bookdepot.backups.keep_days' => 14]);

        $old = $directory.'/bookdepot-2020-01-01-023000.sql.gz';
        File::put($old, 'old');
        touch($old, now()->subDays(20)->getTimestamp());
        $recent = $directory.'/bookdepot-recent.sql.gz';
        File::put($recent, 'recent');
        touch($recent, now()->subDays(3)->getTimestamp());

        Process::fake(['*mysqldump*' => Process::result('-- MySQL dump'.PHP_EOL.'CREATE TABLE `shops` ();')]);

        $this->artisan('bookdepot:backup')->assertSuccessful();

        // The password travels in an options file, never on the command line.
        Process::assertRan(fn ($process) => str_contains(implode(' ', (array) $process->command), '--defaults-extra-file=')
            && ! str_contains(implode(' ', (array) $process->command), '--password'));
        $this->assertFileDoesNotExist($old);
        $this->assertFileExists($recent);
        $new = collect(File::glob($directory.'/*.sql.gz'))->reject(fn ($path) => $path === $recent)->sole();
        $this->assertStringContainsString('CREATE TABLE `shops`', gzdecode(File::get($new)));

        File::deleteDirectory($directory);
    }

    public function test_a_failed_backup_leaves_no_file_behind(): void
    {
        $directory = storage_path('framework/testing/backups-failed');
        File::deleteDirectory($directory);
        config(['bookdepot.backups.path' => $directory]);
        Process::fake(['*' => Process::result(errorOutput: 'Access denied', exitCode: 2)]);

        $this->artisan('bookdepot:backup')->assertFailed();

        $this->assertSame([], File::glob($directory.'/*.sql.gz'));
        File::deleteDirectory($directory);
    }
}
