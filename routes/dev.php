<?php

use App\Http\Controllers\Dev\HeroziDemoController;
use App\Livewire\Dev\Playground;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Local-only routes
|--------------------------------------------------------------------------
| Loaded from bootstrap/app.php only when APP_ENV=local, so none of these
| exist in production.
|
|  /_dev/herozi/{page}   The original Herozi demo pages, for visual reference.
|  /_dev/playground/...  Pages that exercise the SPA shell (wire:navigate,
|                        charts, dropdowns, date pickers, modals).
*/

Route::prefix('_dev')->name('dev.')->group(function () {
    Route::get('herozi/{page?}', HeroziDemoController::class)
        ->where('page', '[A-Za-z0-9\-]+')
        ->name('herozi');

    Route::livewire('playground', Playground\Dashboard::class)->name('playground');
    Route::livewire('playground/forms', Playground\Forms::class)->name('playground.forms');
    Route::livewire('playground/table', Playground\Table::class)->name('playground.table');
    Route::livewire('playground/nested/{page}', Playground\Nested::class)
        ->whereIn('page', ['one', 'two'])
        ->name('playground.nested');
});
