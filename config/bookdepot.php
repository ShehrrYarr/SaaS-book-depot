<?php

/*
|--------------------------------------------------------------------------
| BookDepot platform settings
|--------------------------------------------------------------------------
| Shop-level settings live on each shop (shops.settings); these are for the
| platform as a whole.
*/

return [

    // Shown to shop staff when their shop is suspended or expired.
    'support' => [
        'name' => env('BOOKDEPOT_SUPPORT_NAME', 'BookDepot support'),
        'phone' => env('BOOKDEPOT_SUPPORT_PHONE'),
        'email' => env('BOOKDEPOT_SUPPORT_EMAIL'),
    ],

    // Suggestions for the free-text plan name on a shop.
    'plans' => ['Trial', 'Basic', 'Standard', 'Premium'],

    // Nightly database backups (php artisan bookdepot:backup, run by the scheduler).
    'backups' => [
        'path' => env('BACKUP_PATH', storage_path('app/backups')),
        'keep_days' => (int) env('BACKUP_KEEP_DAYS', 14),
        'time' => env('BACKUP_TIME', '02:30'),
        // Full path if mysqldump isn't on the PATH (e.g. WAMP's C:/wamp64/bin/mysql/mysql9.1.0/bin/mysqldump.exe).
        'mysqldump' => env('BACKUP_MYSQLDUMP', 'mysqldump'),
    ],

    // Addresses of a load balancer or proxy in front of the app (comma-separated, or *).
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    // Brute-force protection for both login pages.
    'login' => [
        'max_attempts' => 5,
        // Wrong passwords from one address, across every account and shop.
        'max_attempts_per_address' => 20,
        'decay_seconds' => 60,
    ],

];
