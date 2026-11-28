<?php

use App\Livewire\Dev\Playground;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Local-only routes
|--------------------------------------------------------------------------
| Loaded from bootstrap/app.php only when APP_ENV=local, so none of these
| exist in production.
|
|  /_dev/playground/...  Pages that exercise the SPA shell (wire:navigate,
|                        charts, dropdowns, date pickers, modals).
|
| The original Herozi demo pages were removed in Phase 6; the template's
| own package has them if a reference is needed.
*/

Route::prefix('_dev')->name('dev.')->group(function () {
    Route::livewire('playground', Playground\Dashboard::class)->name('playground');
    Route::livewire('playground/forms', Playground\Forms::class)->name('playground.forms');
    Route::livewire('playground/table', Playground\Table::class)->name('playground.table');
    Route::livewire('playground/nested/{page}', Playground\Nested::class)
        ->whereIn('page', ['one', 'two'])
        ->name('playground.nested');
});
