<?php

namespace Tests\Concerns;

use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use App\Models\Unit;
use App\Services\Catalog\SaveProduct;
use App\Support\Tenancy\CurrentShop;

/** Catalog data built the way the product form builds it (through SaveProduct). */
trait CreatesCatalog
{
    protected function category(Shop $shop, string $name = 'Notebooks', ?string $code = 'NBK', ?Category $parent = null): Category
    {
        return CurrentShop::runAs($shop, fn () => Category::create(['name' => $name, 'code' => $code, 'parent_id' => $parent?->id]));
    }

    protected function unitId(Shop $shop, string $name): int
    {
        return CurrentShop::runAs($shop, fn () => (int) Unit::query()->where('name', $name)->value('id'));
    }

    /** A product with sensible defaults; anything in $data replaces them. */
    protected function product(Shop $shop, array $data = []): Product
    {
        return CurrentShop::runAs($shop, function () use ($data) {
            $categoryId = $data['category_id'] ?? Category::query()->value('id') ?? Category::create(['name' => 'General', 'code' => 'GEN'])->id;

            return app(SaveProduct::class)->handle(null, array_replace([
                'name' => 'Register 200 pages',
                'category_id' => $categoryId,
                'base_unit_id' => Unit::query()->where('name', 'Piece')->value('id'),
                'track_stock' => true,
                'is_active' => true,
                'has_options' => false,
                'options' => [],
                'variants' => [['retail_price' => '180', 'cost_price' => '120']],
                'packs' => [],
            ], $data));
        });
    }
}
