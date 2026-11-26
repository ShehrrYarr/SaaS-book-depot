<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * `php artisan migrate:fresh --seed` on a development machine gives you a
     * Super Admin plus three demo shops. In production only the Super Admin
     * is created, from SEED_SUPER_ADMIN_* environment variables.
     * Sign-in details for local use: docs/LOCAL_SETUP.md.
     */
    public function run(): void
    {
        $this->call(SuperAdminSeeder::class);

        if (app()->environment(['local', 'testing'])) {
            $this->call(DemoShopsSeeder::class);
        }
    }
}
