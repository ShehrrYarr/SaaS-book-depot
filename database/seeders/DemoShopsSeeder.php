<?php

namespace Database\Seeders;

use App\Enums\ShopStatus;
use App\Models\Shop;
use App\Services\Shops\CreateShop;
use App\Support\Permissions\DefaultRoles;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Fictional demo shops for development machines (local and testing) and for
 * the demo site (`php artisan bookdepot:demo-reset`; the list is App\Support\Demo::SHOPS). Every demo
 * account's password is "password". Listed in docs/LOCAL_SETUP.md.
 */
class DemoShopsSeeder extends Seeder
{
    private const PASSWORD = 'password';

    public function run(CreateShop $createShop): void
    {
        $shops = [
            [
                'shop' => [
                    'name' => 'Al-Noor Book Depot', 'slug' => 'al-noor', 'city' => 'Lahore',
                    'phone' => '0300 1112233', 'email' => 'hello@al-noor.test', 'address' => 'Shop 12, Urdu Bazaar',
                    'status' => ShopStatus::Active, 'plan_name' => 'Standard', 'expires_at' => now()->addYear()->toDateString(),
                ],
                'admin' => ['name' => 'Bilal Ahmed', 'email' => 'owner@al-noor.test'],
                'catalog' => true,
                'staff' => [
                    ['name' => 'Sana Iqbal', 'email' => 'cashier@al-noor.test', 'role' => DefaultRoles::CASHIER],
                    ['name' => 'Usman Tariq', 'email' => 'stock@al-noor.test', 'role' => DefaultRoles::INVENTORY_MANAGER],
                ],
            ],
            [
                // Trial ending in 5 days, so its staff see the renewal banner.
                'shop' => [
                    'name' => 'Iqra Stationers', 'slug' => 'iqra', 'city' => 'Rawalpindi',
                    'phone' => '0321 4445566', 'address' => 'Commercial Market, Satellite Town',
                    'status' => ShopStatus::Trial, 'plan_name' => 'Trial', 'expires_at' => now()->addDays(5)->toDateString(),
                ],
                'admin' => ['name' => 'Hina Khan', 'email' => 'owner@iqra.test'],
                'staff' => [
                    ['name' => 'Ali Raza', 'email' => 'cashier@iqra.test', 'role' => DefaultRoles::CASHIER],
                ],
            ],
            [
                // Suspended, so its login page shows the "contact support" message.
                'shop' => [
                    'name' => 'City School Supplies', 'slug' => 'city-school', 'city' => 'Karachi',
                    'status' => ShopStatus::Suspended, 'plan_name' => 'Basic', 'expires_at' => now()->addMonths(2)->toDateString(),
                    'suspended_at' => now(), 'suspension_reason' => 'Payment overdue (demo)',
                ],
                'admin' => ['name' => 'Farhan Siddiqui', 'email' => 'owner@city-school.test'],
                'staff' => [],
            ],
        ];

        foreach ($shops as $demo) {
            if (Shop::query()->where('slug', $demo['shop']['slug'])->exists()) {
                continue;
            }

            $shop = $createShop->handle($demo['shop'], $demo['admin'] + ['password' => self::PASSWORD], withStarterCategories: true);

            CurrentShop::runAs($shop, function () use ($shop, $demo) {
                foreach ($demo['staff'] as $member) {
                    $shop->users()->create([
                        'name' => $member['name'],
                        'email' => $member['email'],
                        'password' => self::PASSWORD,
                    ])->assignRole($member['role']);
                }
            });

            if ($demo['catalog'] ?? false) {
                // Set up as it was about three months ago, then its trading since, then today's demo.
                Carbon::setTestNow(now()->subDays(DemoHistorySeeder::DAYS + 5));
                try {
                    app(DemoCatalogSeeder::class)->seed($shop);
                    app(DemoAccountsSeeder::class)->seed($shop);
                } finally {
                    Carbon::setTestNow();
                }
                app(DemoHistorySeeder::class)->seed($shop);
                app(DemoSalesSeeder::class)->seed($shop);
            }
        }
    }
}
