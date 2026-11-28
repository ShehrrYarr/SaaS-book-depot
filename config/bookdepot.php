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

    // The landing page's WhatsApp button and links (international format: 923001234567).
    'contact' => [
        'whatsapp' => env('BOOKDEPOT_WHATSAPP', '923120883979'),
    ],

    // The public demo: a separate copy of the app with its own database
    // (docs/DEPLOYMENT.md, "Demo site").
    'demo' => [
        // On the demo site only: one-click sign-in at /try/{role}, the demo
        // banner, account and settings changes turned off, and the nightly
        // rebuild of the demo shop. Never turn it on for the real site.
        'enabled' => (bool) env('BOOKDEPOT_DEMO', false),
        // On the real site: the demo site's address, where the landing page's
        // "Try as …" buttons go. Leave it empty on the demo site itself.
        'url' => env('BOOKDEPOT_DEMO_URL'),
        // The demo shop visitors are signed in to (made by DemoShopsSeeder).
        'shop' => 'al-noor',
        'reset_time' => env('BOOKDEPOT_DEMO_RESET_TIME', '03:00'),
    ],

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
