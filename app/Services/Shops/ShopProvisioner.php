<?php

namespace App\Services\Shops;

use App\Models\Location;
use App\Models\Role;
use App\Models\Shop;
use App\Support\Permissions\DefaultRoles;
use App\Support\Permissions\PermissionRegistry;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Support\Facades\DB;

/**
 * Gives a shop everything it needs to start working. Idempotent: it only
 * adds what's missing, so it runs again safely for existing shops whenever a
 * later phase adds a step (Cash in Hand account, print settings, …).
 */
final class ShopProvisioner
{
    public function provision(Shop $shop): void
    {
        PermissionRegistry::sync();

        CurrentShop::runAs($shop, function () use ($shop) {
            DB::transaction(function () use ($shop) {
                $this->ensureDefaultLocation();
                $this->ensureDefaultRoles($shop);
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
}
