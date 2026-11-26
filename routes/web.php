<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web routes
|--------------------------------------------------------------------------
| Phase 0 only has a placeholder home page. Phase 1 adds the "Find your
| shop" page here, the Super Admin portal under /admin and each shop's app
| under /shop/{slug}.
|
| Local-only routes (Herozi demo pages, SPA playground) live in
| routes/dev.php and are loaded from bootstrap/app.php.
*/

Route::view('/', 'welcome')->name('home');
