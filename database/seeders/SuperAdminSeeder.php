<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use RuntimeException;

/** The platform's first Super Admin. Set SEED_SUPER_ADMIN_* in .env for real installs. */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('SEED_SUPER_ADMIN_EMAIL', 'admin@bookdepot.test');
        $password = env('SEED_SUPER_ADMIN_PASSWORD', 'password');

        if (app()->isProduction() && ($email === 'admin@bookdepot.test' || $password === 'password')) {
            throw new RuntimeException('Set SEED_SUPER_ADMIN_EMAIL and SEED_SUPER_ADMIN_PASSWORD before seeding production.');
        }

        Admin::query()->firstOrCreate(['email' => $email], [
            'name' => env('SEED_SUPER_ADMIN_NAME', 'Platform Admin'),
            'password' => $password,
        ]);
    }
}
