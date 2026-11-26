<?php

namespace App\Services\Shops;

use App\Enums\AccountType;
use App\Models\AcademicSession;
use App\Models\Account;
use App\Models\Category;
use App\Models\Customer;
use App\Models\ExpenseCategory;
use App\Models\Grade;
use App\Models\Location;
use App\Models\Role;
use App\Models\Shop;
use App\Models\Unit;
use App\Support\Permissions\DefaultRoles;
use App\Support\Permissions\PermissionRegistry;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Support\Facades\DB;

/**
 * Gives a shop everything it needs to start working. Idempotent: it only
 * adds what's missing, so it runs again safely for existing shops whenever a
 * later phase adds a step (print settings in Phase 4, …).
 *
 * Starter lists (units, classes, categories) are added only when the shop
 * has none at all, so anything a shop deliberately removed stays removed.
 */
final class ShopProvisioner
{
    public function provision(Shop $shop, bool $withStarterCategories = false): void
    {
        PermissionRegistry::sync();

        CurrentShop::runAs($shop, function () use ($shop, $withStarterCategories) {
            DB::transaction(function () use ($shop, $withStarterCategories) {
                $this->ensureDefaultLocation();
                $this->ensureDefaultRoles($shop);
                $this->ensureUnits();
                $this->ensureGrades();
                $this->ensureAcademicSession();
                $this->ensureCashInHand();
                $this->ensureWalkInCustomer();
                $this->ensureExpenseCategories();

                if ($withStarterCategories) {
                    $this->ensureStarterCategories();
                }
            });
        });
    }

    private function ensureDefaultLocation(): void
    {
        if (! Location::query()->where('is_default', true)->exists()) {
            Location::create(['name' => 'Main', 'is_default' => true]);
        }
    }

    /**
     * Creates missing default roles. Existing editable roles are left alone
     * (the shop may have customised them); the protected Shop Admin role is
     * re-synced so it always has every permission, including new ones.
     */
    private function ensureDefaultRoles(Shop $shop): void
    {
        foreach (DefaultRoles::definitions() as $name => $definition) {
            $role = Role::query()
                ->where('shop_id', $shop->id)
                ->where('name', $name)
                ->where('guard_name', PermissionRegistry::GUARD)
                ->first();

            if (! $role) {
                $role = Role::create([
                    'name' => $name,
                    'guard_name' => PermissionRegistry::GUARD,
                    'shop_id' => $shop->id,
                    'description' => $definition['description'],
                    'is_system' => $definition['system'],
                    'max_discount_percent' => $definition['max_discount'],
                ]);
                $role->syncPermissions($definition['permissions']);

                continue;
            }

            if ($role->is_system) {
                $role->syncPermissions($definition['permissions']);
            }
        }
    }

    private function ensureUnits(): void
    {
        if (Unit::query()->exists()) {
            return;
        }

        foreach (StarterCatalog::units() as $order => [$name, $short, $factor]) {
            Unit::create(['name' => $name, 'short_name' => $short, 'default_factor' => $factor, 'sort_order' => $order]);
        }
    }

    private function ensureGrades(): void
    {
        if (Grade::query()->exists()) {
            return;
        }

        foreach (StarterCatalog::grades() as $order => $name) {
            Grade::create(['name' => $name, 'sort_order' => $order]);
        }
    }

    private function ensureAcademicSession(): void
    {
        if (AcademicSession::query()->exists()) {
            return;
        }

        AcademicSession::create(AcademicSession::suggestFor(today()) + ['is_current' => true]);
    }

    /** Every shop has exactly one Cash in Hand account; it can't be deleted. */
    private function ensureCashInHand(): void
    {
        if (! Account::query()->where('type', AccountType::Cash)->where('is_system', true)->exists()) {
            Account::create(['type' => AccountType::Cash, 'name' => Account::CASH_IN_HAND, 'is_system' => true]);
        }
    }

    /** The default customer for cash sales; hidden from customer lists. */
    private function ensureWalkInCustomer(): void
    {
        if (! Customer::query()->where('is_walk_in', true)->exists()) {
            Customer::create(['name' => Customer::WALK_IN, 'is_walk_in' => true]);
        }
    }

    private function ensureExpenseCategories(): void
    {
        if (ExpenseCategory::query()->exists()) {
            return;
        }

        foreach (StarterCatalog::expenseCategories() as $order => $name) {
            ExpenseCategory::create(['name' => $name, 'sort_order' => $order]);
        }
    }

    private function ensureStarterCategories(): void
    {
        if (Category::query()->exists()) {
            return;
        }

        foreach (StarterCatalog::categories() as $order => [$name, $code, $children]) {
            $parent = Category::create(['name' => $name, 'code' => $code, 'sort_order' => $order]);

            foreach ($children as $childOrder => $child) {
                Category::create(['name' => $child, 'parent_id' => $parent->id, 'sort_order' => $childOrder]);
            }
        }
    }
}
