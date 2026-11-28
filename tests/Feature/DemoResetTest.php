<?php

namespace Tests\Feature;

use App\Models\ClassSet;
use App\Models\Product;
use App\Models\Shop;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesShops;
use Tests\TestCase;

/**
 * The nightly demo rebuild, run for real. It wipes the database, so this
 * class migrates the test database itself (no RefreshDatabase) and leaves it
 * freshly migrated and empty for the next class.
 */
class DemoResetTest extends TestCase
{
    use CreatesShops;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate:fresh');
    }

    protected function tearDown(): void
    {
        DB::prohibitDestructiveCommands(false);
        $this->artisan('migrate:fresh');
        parent::tearDown();
    }

    public function test_the_rebuild_wipes_and_reseeds_even_where_destructive_commands_are_blocked(): void
    {
        config(['bookdepot.demo.enabled' => true]);
        $this->createShop(['slug' => 'al-noor', 'name' => 'Renamed by a visitor']);
        DB::prohibitDestructiveCommands(true); // as on a live server (AppServiceProvider)

        $this->artisan('bookdepot:demo-reset', ['--force' => true])->assertSuccessful();

        $this->assertSame(['al-noor', 'city-school', 'iqra'], Shop::query()->orderBy('slug')->pluck('slug')->all());
        $shop = Shop::query()->where('slug', 'al-noor')->sole();
        $this->assertSame('Al-Noor Book Depot', $shop->name, 'Whatever visitors changed is gone.');
        CurrentShop::runAs($shop, function () {
            $this->assertGreaterThanOrEqual(50, Product::query()->count());
            $this->assertSame(0, Product::query()->whereNull('image_path')->count());
            $this->assertSame(4, ClassSet::query()->count());
        });
        $this->assertFileDoesNotExist(storage_path('framework/down'), 'The site is back up.');
    }
}
