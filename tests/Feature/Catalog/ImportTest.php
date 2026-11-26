<?php

namespace Tests\Feature\Catalog;

use App\Livewire\Shop\Catalog\Import;
use App\Models\Category;
use App\Models\Product;
use App\Services\Catalog\CatalogImport;
use App\Support\Decimal;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;
use Tests\Concerns\CreatesCatalog;
use Tests\Concerns\CreatesShops;
use Tests\TestCase;

class ImportTest extends TestCase
{
    use CreatesCatalog, CreatesShops, RefreshDatabase;

    private const HEADER = 'Item name,Category,Subcategory,Publisher / brand,Class,Option 1 name,Option 1 value,SKU,Barcode,Cost price,Retail price,Opening stock,Pack unit,Pack size,Pack retail price';

    public function test_the_template_downloads_with_every_column(): void
    {
        $shop = $this->createShop();

        $response = $this->actingAs($shop->primaryAdmin(), 'web')->get(route('shop.products.import.template', $shop));

        $response->assertOk()->assertDownload('bookdepot-items-template.xlsx');

        $reader = new Reader;
        $reader->open($response->getFile()->getPathname());
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $this->assertSame(array_values(CatalogImport::COLUMNS), $row->toArray());
                break;
            }
            break;
        }
        $reader->close();
    }

    public function test_an_import_creates_items_groups_variants_and_reports_problem_rows(): void
    {
        $shop = $this->createShop();
        CurrentShop::set($shop);

        $csv = implode("\n", [
            self::HEADER,
            'Crescent Reader 6,Textbooks,Middle (6–8),Crescent Press,6,,,,,500,700,10,,,',   // row 2 ("6" finds Class 6)
            'School shirt,Uniforms,Shirts,,,Size,28,,,400,650,5,,,',                           // rows 3–4: one item, two sizes
            'School shirt,Uniforms,Shirts,,,Size,30,,,420,700,5,,,',
            'Ball pen,Pens & Pencils,,,,,,,,20,30,100,Box,10,280',                              // row 5: with a box of 10
            'Odd pack,Pens & Pencils,,,,,,,,,50,,Crate,5,200',                                  // row 6: unknown unit
            'No price,Pens & Pencils,,,,,,,,,,,,,',                                             // row 7: retail price missing
            'Trousers,Uniforms,,,,Size,28,,,,800,,,,',                                          // rows 8–9: one bad row skips the item
            'Trousers,Uniforms,,,,Size,30,,,,abc,,,,',
        ]);

        $page = Livewire::actingAs($shop->primaryAdmin(), 'web')
            ->test(Import::class)
            ->set('file', UploadedFile::fake()->createWithContent('items.csv', $csv))
            ->assertHasNoErrors()
            ->assertSet('summary.rows', 8)
            ->assertSet('summary.creates', 3)
            ->assertSet('summary.variants', 4)
            ->assertSet('summary.problemRows', 4);

        $problems = collect($page->get('summary.problems'))->keyBy('line');
        $this->assertStringContainsString('Unknown pack unit “Crate”', implode(' ', $problems[6]['messages']));
        $this->assertStringContainsString('retail price', implode(' ', $problems[7]['messages']));
        $this->assertStringContainsString('part of the same item as row 9', implode(' ', $problems[8]['messages']));
        $this->assertSame(0, Product::query()->count(), 'Checking saves nothing.');

        $page->call('runImport')->assertSet('result.created', 3)->assertSet('result.variants', 4);

        $shirt = Product::query()->where('name', 'School shirt')->firstOrFail();
        $this->assertSame(['28', '30'], $shirt->variants->pluck('option1')->all());
        $this->assertSame('Uniforms › Shirts', $shirt->category->fullName());

        $pen = Product::query()->where('name', 'Ball pen')->firstOrFail();
        $box = $pen->variants->first()->units->firstWhere('is_base', false);
        $this->assertSame(['10.000', '280.00'], [$box->factor, $box->retail_price]);
        $this->assertSame('100', Decimal::trim($pen->variants->first()->onHand()));

        $this->assertSame('Class 6', Product::query()->where('name', 'Crescent Reader 6')->first()->grade->name);
        $this->assertSame(1, Category::query()->where('name', 'Uniforms')->count());
        $this->assertDatabaseHas('audit_logs', ['event' => 'catalog.imported']);
    }

    public function test_rows_with_an_existing_sku_update_its_prices(): void
    {
        $shop = $this->createShop();
        $variant = $this->product($shop, ['variants' => [['sku' => 'PEN-1', 'retail_price' => '30', 'cost_price' => '20', 'opening_stock' => '10']]])->variants->first();
        CurrentShop::set($shop);

        $csv = self::HEADER."\n".'Ball pen,Pens,,,,,,PEN-1,,22,35,999,,,';

        Livewire::actingAs($shop->primaryAdmin(), 'web')
            ->test(Import::class)
            ->set('file', UploadedFile::fake()->createWithContent('prices.csv', $csv))
            ->assertSet('summary.updates', 1)
            ->assertSet('summary.creates', 0)
            ->call('runImport')
            ->assertSet('result.updated', 1);

        $variant->refresh();
        $this->assertSame('35.00', $variant->baseUnit->retail_price);
        $this->assertSame('22.0000', $variant->cost_price);
        $this->assertSame('10', Decimal::trim($variant->onHand()), 'Opening stock on an update row is ignored.');
        $this->assertSame(1, Product::query()->count());
    }

    public function test_a_file_without_the_required_columns_is_refused(): void
    {
        $shop = $this->createShop();
        CurrentShop::set($shop);

        Livewire::actingAs($shop->primaryAdmin(), 'web')
            ->test(Import::class)
            ->set('file', UploadedFile::fake()->createWithContent('wrong.csv', "Name,Colour\nPen,Blue"))
            ->assertHasErrors('file')
            ->assertSet('summary', null);
    }
}
