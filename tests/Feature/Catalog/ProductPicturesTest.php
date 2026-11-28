<?php

namespace Tests\Feature\Catalog;

use App\Enums\ShopStatus;
use App\Livewire\Shop\Catalog\Products\Form as ProductForm;
use App\Livewire\Shop\Catalog\Products\Show as ProductPage;
use App\Models\ClassSet;
use App\Models\Product;
use App\Services\Catalog\ProductImages;
use App\Services\Shops\CreateShop;
use App\Support\Tenancy\CurrentShop;
use Database\Seeders\DemoCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\CreatesCatalog;
use Tests\Concerns\CreatesShops;
use Tests\TestCase;

class ProductPicturesTest extends TestCase
{
    use CreatesCatalog, CreatesShops, RefreshDatabase;

    public function test_the_form_stores_a_small_webp_for_the_item_and_one_variant(): void
    {
        $shop = $this->createShop();
        $category = $this->category($shop, 'Pens', 'PEN');
        CurrentShop::set($shop);

        $form = Livewire::actingAs($shop->primaryAdmin(), 'web')
            ->test(ProductForm::class)
            ->set('name', 'Ball pen')
            ->set('category_id', (string) $category->id)
            ->set('has_options', true)
            ->set('options.0.name', 'Colour')
            ->set('options.0.values', 'Blue, Red')
            ->call('generateVariants')
            ->set('variants.0.retail_price', '30')
            ->call('fillDown', 'retail_price');
        $redKey = $form->get('variants')[1]['key'];

        $form->set('picture', UploadedFile::fake()->image('pens.jpg', 2400, 1800))
            ->set("variantPictures.{$redKey}", UploadedFile::fake()->image('red.png', 600, 600))
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect();

        $product = Product::query()->with('variants.product')->where('name', 'Ball pen')->firstOrFail();
        $this->assertStringStartsWith('product-images/'.$shop->id.'/', $product->image_path);
        $this->assertStringEndsWith('.webp', $product->image_path);
        [$width, $height] = getimagesizefromstring(Storage::disk('local')->get($product->image_path));
        $this->assertSame([800, 600], [$width, $height], 'Shrunk to 800 px on the long side.');

        [$blue, $red] = $product->variants->all();
        $this->assertNull($blue->image_path);
        $this->assertStringEndsWith('.webp', $red->image_path);
        $this->assertStringContainsString('/media/variants/'.$red->id.'/image', $red->imageUrl());
        $this->assertStringContainsString('/media/products/'.$product->id.'/image', $blue->imageUrl(), 'A variant without its own picture shows the item’s.');
    }

    public function test_pictures_are_only_served_inside_their_own_shop(): void
    {
        $a = $this->createShop();
        $b = $this->createShop([], 'owner-b@example.test');
        $product = $this->product($a);
        CurrentShop::runAs($a, fn () => ProductImages::replace($product, UploadedFile::fake()->image('cover.jpg', 300, 400)));

        $this->actingAs($a->primaryAdmin(), 'web')
            ->get(route('shop.media.product', ['shop' => $a, 'product' => $product]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($b->primaryAdmin(), 'web')
            ->get(route('shop.media.product', ['shop' => $b, 'product' => $product]))
            ->assertNotFound();

        auth('web')->logout();
        $this->get(route('shop.media.product', ['shop' => $a, 'product' => $product]))->assertRedirect();
    }

    public function test_a_file_that_isnt_a_picture_is_refused(): void
    {
        $shop = $this->createShop();
        $product = $this->product($shop);
        CurrentShop::set($shop);

        Livewire::actingAs($shop->primaryAdmin(), 'web')
            ->test(ProductForm::class, ['product' => $product])
            ->set('picture', UploadedFile::fake()->create('price-list.pdf', 20, 'application/pdf'))
            ->assertHasErrors('picture')
            ->call('save')
            ->assertHasErrors('picture');

        $this->assertNull($product->fresh()->image_path);
    }

    public function test_replaced_removed_and_deleted_pictures_leave_no_files_behind(): void
    {
        $shop = $this->createShop();
        $product = $this->product($shop);
        CurrentShop::set($shop);
        $disk = Storage::disk('local');

        ProductImages::replace($product, UploadedFile::fake()->image('first.jpg', 300, 300));
        $first = $product->image_path;
        ProductImages::replace($product, UploadedFile::fake()->image('second.jpg', 300, 300));
        $this->assertFalse($disk->exists($first), 'The old picture is deleted.');
        $second = $product->image_path;

        Livewire::actingAs($shop->primaryAdmin(), 'web')
            ->test(ProductForm::class, ['product' => $product->fresh()])
            ->call('clearPicture')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertNull($product->fresh()->image_path);
        $this->assertFalse($disk->exists($second));
        $this->assertDatabaseHas('audit_logs', ['event' => 'product.updated', 'description' => "Changed the pictures of {$product->name}"]);

        // Deleting an item (never sold) takes its pictures with it.
        $variant = $product->variants()->first();
        ProductImages::replace($variant, UploadedFile::fake()->image('variant.jpg', 200, 200));
        $variantPicture = $variant->image_path;
        Livewire::actingAs($shop->primaryAdmin(), 'web')
            ->test(ProductPage::class, ['product' => $product->fresh()])
            ->call('delete');
        $this->assertNull(Product::query()->find($product->id));
        $this->assertFalse($disk->exists($variantPicture));
    }

    public function test_the_demo_catalog_gets_drawn_pictures_served_as_harmless_images(): void
    {
        $shop = app(CreateShop::class)->handle(
            ['name' => 'Demo depot', 'slug' => 'demo-depot', 'status' => ShopStatus::Active, 'plan_name' => 'Standard', 'expires_at' => now()->addYear()->toDateString()],
            ['name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'password'],
            withStarterCategories: true,
        );
        app(DemoCatalogSeeder::class)->seed($shop);
        CurrentShop::set($shop);

        $products = Product::query()->with('variants')->get();
        $this->assertGreaterThanOrEqual(50, $products->count(), 'The demo shop has a full shelf.');
        $this->assertSame([], $products->reject(fn (Product $item) => str_ends_with((string) $item->image_path, '.svg'))->pluck('name')->all(), 'Every demo item has a drawing.');
        $this->assertSame(4, ClassSet::query()->count(), 'Green Valley’s Class 4, 5 and 6 sets and Sunrise’s Class 5.');

        // Topping up an existing shop adds nothing twice.
        app(DemoCatalogSeeder::class)->seedShelves($shop);
        $this->assertSame($products->count(), Product::query()->count());
        $pens = $products->firstWhere('name', 'Roshan ball pen');
        $this->assertTrue($pens->variants->every(fn ($variant) => $variant->image_path !== null), 'Each pen colour has its own.');

        $this->actingAs($shop->primaryAdmin(), 'web')
            ->get(route('shop.media.variant', ['shop' => $shop, 'variant' => $pens->variants->first()]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertHeader('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'; sandbox");
    }
}
