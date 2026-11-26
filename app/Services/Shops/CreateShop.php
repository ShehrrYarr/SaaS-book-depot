<?php

namespace App\Services\Shops;

use App\Models\Shop;
use App\Models\User;
use App\Support\Audit;
use App\Support\Permissions\DefaultRoles;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Support\Facades\DB;

/** Creates a shop, provisions it, and creates its first Shop Admin account. */
final class CreateShop
{
    public function __construct(private readonly ShopProvisioner $provisioner) {}

    /**
     * @param  array<string, mixed>  $shopData  Shop attributes (name, slug, status, plan_name, expires_at, …)
     * @param  array{name: string, email: string, password: string, phone?: ?string}  $adminData
     * @param  bool  $withStarterCategories  add the book-depot category tree (Textbooks, Notebooks & Registers, …)
     */
    public function handle(array $shopData, array $adminData, bool $withStarterCategories = false): Shop
    {
        return DB::transaction(function () use ($shopData, $adminData, $withStarterCategories) {
            $shop = Shop::create($shopData);
            $this->provisioner->provision($shop, $withStarterCategories);

            $admin = CurrentShop::runAs($shop, function () use ($shop, $adminData): User {
                $user = $shop->users()->create($adminData + ['is_active' => true]);
                $user->assignRole(DefaultRoles::SHOP_ADMIN);

                return $user;
            });

            Audit::record('shop.created', "Created shop “{$shop->name}”", $shop, [
                'status' => $shop->status->value,
                'plan' => $shop->plan_name,
                'expires_at' => $shop->expires_at?->toDateString(),
                'admin_email' => $admin->email,
            ], $shop);

            return $shop;
        });
    }
}
