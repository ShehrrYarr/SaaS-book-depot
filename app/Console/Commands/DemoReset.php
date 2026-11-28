<?php

namespace App\Console\Commands;

use App\Models\Shop;
use App\Services\Catalog\ProductImages;
use App\Support\Demo;
use Database\Seeders\DemoShopsSeeder;
use Illuminate\Console\Command;
use Illuminate\Database\Console\Migrations\FreshCommand;
use Illuminate\Database\Console\WipeCommand;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

use function Laravel\Prompts\confirm;

/**
 * Demo site only: wipes the database (and the product pictures visitors
 * uploaded) and builds the demo shops again, so whatever visitors changed
 * during the day is gone. Run every night by the scheduler, and once by hand
 * to set up a new demo site.
 *
 * Wiping is refused unless demo mode is on AND every shop in the database is
 * one of the demo shops, so pointing it at a real database does nothing.
 */
class DemoReset extends Command
{
    protected $signature = 'bookdepot:demo-reset {--force : Don’t ask first (the nightly schedule uses this)}';

    protected $description = 'Demo site only: wipe the database and rebuild the demo shops';

    public function handle(): int
    {
        if (! Demo::enabled()) {
            $this->error('Demo mode is off, so nothing was wiped. This only runs on the demo site (BOOKDEPOT_DEMO=true).');

            return self::FAILURE;
        }

        $others = Schema::hasTable('shops')
            ? Shop::query()->whereNotIn('slug', Demo::SHOPS)->orderBy('slug')->pluck('slug')
            : collect();

        if ($others->isNotEmpty()) {
            $this->error('Nothing was wiped: this database has shops that aren’t demo shops ('.$others->implode(', ').'). Check that this is the demo site’s own database.');
            Log::error('Demo reset refused: the database has shops that aren’t demo shops.', ['shops' => $others->all()]);

            return self::FAILURE;
        }

        $database = DB::connection()->getDatabaseName();
        if (! $this->option('force') && ! confirm("Wipe the database “{$database}” and build the demo shops again?", default: false)) {
            $this->line('Nothing was changed.');

            return self::FAILURE;
        }

        // Visitors see the "back in a minute" page while it runs.
        $this->call('down', ['--retry' => 60]);

        try {
            // Live servers block destructive commands (AppServiceProvider); migrate:fresh runs db:wipe, so both are let through here.
            FreshCommand::prohibit(false);
            WipeCommand::prohibit(false);
            $this->call('migrate:fresh', ['--force' => true]);
            if (Shop::query()->exists()) {
                $this->error('The database wasn’t wiped, so the demo shops weren’t rebuilt. Check the database user can drop tables.');
                Log::error('Demo reset: the database still had shops after migrate:fresh.');

                return self::FAILURE;
            }
            Storage::disk(ProductImages::DISK)->deleteDirectory(ProductImages::FOLDER);
            $this->call('db:seed', ['--class' => DemoShopsSeeder::class, '--force' => true]);
            $this->call('permission:cache-reset');
        } finally {
            $this->call('up');
        }

        $this->info('The demo shops are ready.');
        Log::info('The demo site was rebuilt.');

        return self::SUCCESS;
    }
}
