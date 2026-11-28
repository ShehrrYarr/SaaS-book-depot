<?php

namespace Tests\Feature\Catalog;

use App\Enums\PriceLevel;
use App\Enums\ShopStatus;
use App\Livewire\Shop\Catalog\Products\Form as ProductForm;
use App\Models\AcademicSession;
use App\Models\Category;
use App\Models\Grade;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\Unit;
use App\Services\Catalog\ProductCodes;
use App\Services\Catalog\SaveProduct;
use App\Services\Shops\CreateShop;
use App\Support\Decimal;
use App\Support\Permissions\DefaultRoles;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\CreatesCatalog;
use Tests\Concerns\CreatesShops;
use Tests\TestCase;

class ProductsTest extends TestCase
{
    use CreatesCatalog, CreatesShops, RefreshDatabase;

    public function test_a_new_shop_starts_with_units_classes_and_a_current_session(): void
    {
        $shop = $this->createShop();
        CurrentShop::set($shop);

        $this->assertSame('12.000', Unit::query()->where('name', 'Dozen')->value('default_factor'));
        $this->assertSame('500.000', Unit::query()->where('name', 'Ream')->value('default_factor'));
        $this->assertSame(15, Grade::query()->count());
        $this->assertNotNull(AcademicSession::current());
        $this->assertSame(0, Category::query()->count(), 'Categories are only added when asked for.');

        $withTree = app(CreateShop::class)->handle(
            ['name' => 'Tree Books', 'slug' => 'tree-books', 'status' => ShopStatus::Active],
            ['name' => 'Owner', 'email' => 'owner@tree.test', 'password' => 'password'],
            withStarterCategories: true,
        );
        CurrentShop::set($withTree);

        $this->assertSame(7, Category::query()->topLevel()->count());
        $this->assertSame('NBK', Category::query()->where('name', 'Notebooks & Registers')->value('code'));
    }

    public function test_an_item_sold_by_the_piece_and_the_dozen_gets_codes_prices_and_opening_stock(): void
    {
        $shop = $this->createShop();
        $category = $this->category($shop, 'Notebooks', 'NBK');

        $product = $this->product($shop, [
            'category_id' => $category->id,
            'variants' => [['retail_price' => '180', 'wholesale_price' => '160', 'cost_price' => '125', 'opening_stock' => '24']],
            'packs' => [['unit_id' => $this->unitId($shop, 'Dozen'), 'factor' => '12', 'retail_price' => '2000']],
        ]);

        CurrentShop::set($shop);
        $variant = $product->variants->sole();
        $piece = $variant->units->firstWhere('is_base', true);
        $dozen = $variant->units->firstWhere('is_base', false);

        $this->assertMatchesRegularExpression('/^NBK-\d{5}$/', $variant->sku);
        $this->assertTrue(ProductCodes::isValidEan13($piece->barcode));
        $this->assertTrue(ProductCodes::isValidEan13($dozen->barcode));
        $this->assertNotSame($piece->barcode, $dozen->barcode);
        $this->assertSame('12.000', $dozen->factor);
        $this->assertSame('160.00', $piece->priceFor(PriceLevel::Wholesale));
        $this->assertSame('180.00', $piece->priceFor(PriceLevel::School), 'A blank level price falls back to retail.');
        $this->assertSame('2000.00', $dozen->priceFor(PriceLevel::Wholesale));
        $this->assertSame('24', Decimal::trim($variant->onHand()));
        $this->assertSame('125.0000', $variant->fresh()->avg_cost);
        $this->assertDatabaseHas('stock_movements', ['variant_id' => $variant->id, 'type' => 'opening', 'quantity' => 24, 'reference_type' => 'product']);
    }

    public function test_options_create_one_variant_per_combination_and_duplicates_are_refused(): void
    {
        $shop = $this->createShop();

        $product = $this->product($shop, [
            'name' => 'School shirt',
            'has_options' => true,
            'options' => [['name' => 'Size'], ['name' => 'Colour']],
            'variants' => [
                ['option1' => '28', 'option2' => 'White', 'retail_price' => '650'],
                ['option1' => '30', 'option2' => 'White', 'retail_price' => '700'],
            ],
        ]);

        $this->assertSame(['Size', 'Colour'], $product->optionNames());
        $this->assertSame(['28 / White', '30 / White'], $product->variants->map->label()->all());

        try {
            $this->product($shop, [
                'name' => 'Trousers', 'has_options' => true, 'options' => [['name' => 'Size']],
                'variants' => [['option1' => '28', 'retail_price' => '800'], ['option1' => ' 28', 'retail_price' => '800']],
            ]);
            $this->fail('Duplicate variants were accepted.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('variants.1.option1', $e->errors());
        }
    }

    public function test_skus_and_barcodes_are_unique_within_a_shop_but_not_across_shops(): void
    {
        $a = $this->createShop();
        $b = $this->createShop();
        $codes = ['retail_price' => '100', 'sku' => 'REG-1', 'barcode' => '9789690000018'];

        $this->product($a, ['variants' => [$codes]]);
        $this->product($b, ['variants' => [$codes]]); // another shop: fine

        try {
            $this->product($a, ['name' => 'Copy', 'variants' => [$codes]]);
            $this->fail('A duplicate SKU and barcode were accepted.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('variants.0.sku', $e->errors());
            $this->assertArrayHasKey('variants.0.barcode', $e->errors());
        }
    }

    public function test_variants_taken_out_are_deleted_or_archived_depending_on_their_history(): void
    {
        $shop = $this->createShop();
        $product = $this->product($shop, [
            'name' => 'Sweater', 'has_options' => true, 'options' => [['name' => 'Size']],
            'variants' => [
                ['option1' => '24', 'retail_price' => '1200', 'opening_stock' => '5'],
                ['option1' => '26', 'retail_price' => '1200'],
            ],
        ]);
        [$withHistory, $without] = $product->variants->all();

        CurrentShop::set($shop);
        app(SaveProduct::class)->handle($product, [
            'name' => 'Sweater', 'category_id' => $product->category_id, 'base_unit_id' => $product->base_unit_id,
            'has_options' => true, 'options' => [['name' => 'Size']],
            'variants' => [['option1' => '28', 'retail_price' => '1300']],
        ]);

        $this->assertFalse(ProductVariant::query()->findOrFail($withHistory->id)->is_active, 'A variant with stock history is archived.');
        $this->assertNull(ProductVariant::query()->find($without->id), 'A variant without history is deleted.');
        $this->assertSame(2, $product->variants()->count());
    }

    public function test_the_base_unit_cannot_change_once_stock_has_moved(): void
    {
        $shop = $this->createShop();
        $product = $this->product($shop, ['variants' => [['retail_price' => '3', 'opening_stock' => '500']]]);

        CurrentShop::set($shop);
        $this->expectException(ValidationException::class);

        app(SaveProduct::class)->handle($product, [
            'name' => $product->name, 'category_id' => $product->category_id, 'base_unit_id' => $this->unitId($shop, 'Sheet'),
            'variants' => [['id' => $product->variants->first()->id, 'retail_price' => '3']],
        ]);
    }

    public function test_the_product_form_creates_a_uniform_in_several_sizes(): void
    {
        $shop = $this->createShop();
        $category = $this->category($shop, 'Uniforms', 'UNI');
        CurrentShop::set($shop);

        Livewire::actingAs($shop->primaryAdmin(), 'web')
            ->test(ProductForm::class)
            ->set('name', 'School shirt (white)')
            ->set('category_id', (string) $category->id)
            ->set('has_options', true)
            ->assertSet('options.0.name', 'Size')
            ->set('options.0.values', '24, 26, 28')
            ->call('generateVariants')
            ->assertCount('variants', 3)
            ->set('variants.0.retail_price', '650')
            ->set('variants.0.cost_price', '420')
            ->call('fillDown', 'retail_price')
            ->call('fillDown', 'cost_price')
            ->set('variants.2.opening_stock', '10')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect();

        $product = Product::query()->with('variants.baseUnit')->where('name', 'School shirt (white)')->firstOrFail();
        $this->assertSame(['24', '26', '28'], $product->variants->pluck('option1')->all());
        $this->assertSame(['650.00', '650.00', '650.00'], $product->variants->map(fn ($v) => $v->baseUnit->retail_price)->all());
        $this->assertSame('10', Decimal::trim($product->variants[2]->onHand()));
        $this->assertDatabaseHas('audit_logs', ['event' => 'product.created', 'subject_id' => $product->id]);
    }

    public function test_staff_without_the_cost_permission_never_see_or_change_costs(): void
    {
        $shop = $this->createShop();
        $product = $this->product($shop, ['variants' => [['retail_price' => '180', 'cost_price' => '120']]]);

        CurrentShop::set($shop);
        $clerkRole = Role::create(['name' => 'Catalog clerk', 'guard_name' => 'web', 'shop_id' => $shop->id]);
        $clerkRole->givePermissionTo(['products.view', 'products.manage']);
        $clerk = $this->addStaff($shop, 'Catalog clerk');

        Livewire::actingAs($clerk, 'web')
            ->test(ProductForm::class, ['product' => $product])
            ->assertSet('variants.0.cost_price', '')
            ->assertDontSee('Cost price')
            ->set('variants.0.retail_price', '190')
            ->call('save')
            ->assertHasNoErrors();

        $variant = $product->variants()->first();
        $this->assertSame('120.0000', $variant->cost_price, 'The cost price is kept.');
        $this->assertSame('190.00', $variant->baseUnit->retail_price);
    }

    public function test_cashiers_can_look_up_products_but_not_change_them(): void
    {
        $shop = $this->createShop();
        $product = $this->product($shop);
        $cashier = $this->addStaff($shop, DefaultRoles::CASHIER);

        $this->actingAs($cashier, 'web');
        $this->get(route('shop.products.index', $shop))->assertOk()->assertSee('Register 200 pages');
        $this->get(route('shop.products.show', [$shop, $product]))->assertOk()->assertDontSee('Avg. cost');
        $this->get(route('shop.products.create', $shop))->assertForbidden();
        $this->get(route('shop.products.edit', [$shop, $product]))->assertForbidden();
        $this->get(route('shop.adjustments.index', $shop))->assertForbidden();
        $this->get(route('shop.products.import', $shop))->assertForbidden();
    }

    public function test_another_shops_product_is_not_found(): void
    {
        $a = $this->createShop();
        $b = $this->createShop();
        $theirs = $this->product($b, ['name' => 'Their register']);

        $this->actingAs($a->primaryAdmin(), 'web');
        $this->get(route('shop.products.show', [$a, $theirs]))->assertNotFound();
        $this->get(route('shop.products.edit', [$a, $theirs]))->assertNotFound();
        $this->get(route('shop.products.index', ['shop' => $a, 'q' => 'Their']))->assertOk()->assertDontSee('Their register');
    }
}
