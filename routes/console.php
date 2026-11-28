<?php

use App\Support\Demo;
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
// Not on the demo site, whose data is rebuilt every night anyway.
Schedule::command('bookdepot:backup')
    ->dailyAt(config('bookdepot.backups.time'))
    ->skip(fn () => Demo::enabled())
    ->withoutOverlapping()
    ->onFailure(fn () => logger()->error('The nightly database backup failed; see the lines above.'));

// Demo site only: the demo shops are wiped and built again every night.
Schedule::command('bookdepot:demo-reset', ['--force'])
    ->dailyAt(config('bookdepot.demo.reset_time'))
    ->when(fn () => Demo::enabled())
    ->withoutOverlapping()
    ->onFailure(fn () => logger()->error('The nightly demo rebuild failed; see the lines above.'));

// Failed background jobs are kept for a week, then cleared.
Schedule::command('queue:prune-failed', ['--hours' => 168])->weekly();
