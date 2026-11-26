<?php

namespace Tests\Concerns;

use App\Enums\ShopStatus;
use App\Models\Shop;
use App\Models\User;
use App\Services\Shops\CreateShop;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Support\Str;

/** Builds shops the same way the Super Admin does (provisioned, with a Shop Admin). */
trait CreatesShops
{
    protected function createShop(array $attributes = [], string $adminEmail = 'owner@example.test', string $password = 'password'): Shop
    {
        $slug = 'shop-'.Str::lower(Str::random(8));

        return app(CreateShop::class)->handle(array_merge([
            'name' => 'Shop '.$slug,
            'slug' => $slug,
            'status' => ShopStatus::Active,
            'plan_name' => 'Standard',
            'expires_at' => now()->addYear()->toDateString(),
        ], $attributes), ['name' => 'Owner', 'email' => $adminEmail, 'password' => $password]);
    }

    protected function addStaff(Shop $shop, string $role, array $attributes = []): User
    {
        return CurrentShop::runAs($shop, function () use ($shop, $role, $attributes) {
            $user = $shop->users()->create(array_merge([
                'name' => 'Staff '.Str::random(4),
                'email' => Str::lower(Str::random(10)).'@example.test',
                'password' => 'password',
            ], $attributes));
            $user->assignRole($role);

            return $user;
        });
    }
}
