<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Scheduled tasks
|--------------------------------------------------------------------------
| Run by one cron entry on the server (see docs/DEPLOYMENT.md):
|   * * * * * cd /var/www/bookdepot && php artisan schedule:run
| Times are Pakistan time (APP_TIMEZONE).
*/

// A compressed copy of the database every night; older copies are removed.
Schedule::command('bookdepot:backup')
    ->dailyAt(config('bookdepot.backups.time'))
    ->withoutOverlapping()
    ->onFailure(fn () => logger()->error('The nightly database backup failed; see the lines above.'));

// Failed background jobs are kept for a week, then cleared.
Schedule::command('queue:prune-failed', ['--hours' => 168])->weekly();
