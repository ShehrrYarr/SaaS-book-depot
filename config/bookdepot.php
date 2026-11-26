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

    // Brute-force protection for both login pages.
    'login' => [
        'max_attempts' => 5,
        'decay_seconds' => 60,
    ],

];
