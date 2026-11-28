<?php

namespace Database\Seeders;

use App\Enums\AdjustmentReason;
use App\Enums\CustomerType;
use App\Models\AcademicSession;
use App\Models\Category;
use App\Models\ClassSet;
use App\Models\Customer;
use App\Models\Grade;
use App\Models\Product;
use App\Models\Shop;
use App\Models\Unit;
use App\Services\Catalog\ProductCodes;
use App\Services\Catalog\ProductImages;
use App\Services\Catalog\SaveProduct;
use App\Services\Inventory\RecordAdjustment;
use App\Support\Tenancy\CurrentShop;

/**
 * A small fictional catalog for a demo shop: textbooks, a register sold by
 * the piece and by the dozen, a uniform in sizes, pens by colour, paper by
 * the ream, a service, two schools and a Class 5 set. Publishers, brands
 * and schools are made up. Every item gets a drawn picture (DemoPictures),
 * and the pens and chart paper one per colour, so the till looks real.
 */
class DemoCatalogSeeder
{
    public function __construct(
        private readonly SaveProduct $saveProduct,
        private readonly RecordAdjustment $recordAdjustment,
    ) {}

    public function seed(Shop $shop): void
    {
        CurrentShop::runAs($shop, function () {
            $category = fn (string $parent, ?string $child = null) => $child === null
                ? Category::query()->whereNull('parent_id')->where('name', $parent)->value('id')
                : Category::query()->where('name', $child)->whereHas('parent', fn ($q) => $q->where('name', $parent))->value('id');
            $unit = fn (string $name) => Unit::query()->where('name', $name)->value('id');
            $grade = fn (string $name) => Grade::query()->where('name', $name)->value('id');
            $isbn = fn (string $twelve) => $twelve.ProductCodes::ean13CheckDigit($twelve);

            $services = Category::create(['name' => 'Services', 'code' => 'SRV', 'sort_order' => 99]);

            $product = fn (array $data) => $this->saveProduct->handle(null, $data + [
                'base_unit_id' => $unit('Piece'), 'track_stock' => true, 'is_active' => true, 'has_options' => false, 'options' => [], 'packs' => [],
            ]);

            // Textbooks for Class 5
            $books = [];
            foreach ([
                ['Crescent English Reader 5', 'Crescent Press', 'English', '950', '760', '40', '978969000101'],
                ['Lyceum Mathematics 5', 'Lyceum Publishers', 'Mathematics', '1150', '920', '25', '978969000102'],
                ['Indus Urdu Kitab 5', 'Indus Books', 'Urdu', '480', '380', '30', '978969000103'],
                ['Bright Science 5', 'Bright Minds Publishing', 'General Science', '890', '700', '6', '978969000104'],
            ] as [$name, $publisher, $subject, $retail, $cost, $stock, $isbnBase]) {
                $books[$name] = $product([
                    'name' => $name, 'category_id' => $category('Textbooks', 'Primary (1–5)'), 'brand' => $publisher,
                    'grade_id' => $grade('Class 5'), 'subject' => $subject, 'edition' => '2026', 'isbn' => $isbn($isbnBase),
                    'variants' => [['retail_price' => $retail, 'school_price' => (string) round($retail * 0.9), 'cost_price' => $cost, 'opening_stock' => $stock, 'low_stock_threshold' => '8']],
                ]);
            }

            // A register sold by the piece and by the dozen, in three rulings
            $register = $product([
                'name' => 'Register 200 pages (A4)', 'category_id' => $category('Notebooks & Registers', 'Registers'), 'brand' => 'Noor Paper',
                'has_options' => true, 'options' => [['name' => 'Ruling']],
                'variants' => [
                    ['option1' => 'Single line', 'retail_price' => '180', 'wholesale_price' => '160', 'cost_price' => '125', 'opening_stock' => '60'],
                    ['option1' => 'Double line', 'retail_price' => '180', 'wholesale_price' => '160', 'cost_price' => '125', 'opening_stock' => '36'],
                    ['option1' => 'Four line', 'retail_price' => '190', 'wholesale_price' => '170', 'cost_price' => '130', 'opening_stock' => '24'],
                ],
                'packs' => [['unit_id' => $unit('Dozen'), 'factor' => '12', 'retail_price' => '2000', 'wholesale_price' => '1800']],
            ]);

            // A school shirt in seven sizes
            $product([
                'name' => 'School shirt (white)', 'category_id' => $category('Uniforms', 'Shirts'), 'brand' => 'Al-Noor Uniforms',
                'has_options' => true, 'options' => [['name' => 'Size']],
                'variants' => collect(['20', '22', '24', '26', '28', '30', '32'])->map(fn ($size) => [
                    'option1' => $size, 'retail_price' => $size <= 26 ? '650' : '750', 'cost_price' => $size <= 26 ? '420' : '480',
                    'opening_stock' => $size === '24' ? '3' : '10', 'low_stock_threshold' => '4',
                ])->all(),
            ]);

            // Ball pens by colour, also sold by the box of 10
            $pens = $product([
                'name' => 'Roshan ball pen', 'category_id' => $category('Pens & Pencils', 'Ball pens'), 'brand' => 'Roshan',
                'has_options' => true, 'options' => [['name' => 'Colour']],
                'variants' => [
                    ['option1' => 'Blue', 'retail_price' => '30', 'cost_price' => '20', 'opening_stock' => '200'],
                    ['option1' => 'Black', 'retail_price' => '30', 'cost_price' => '20', 'opening_stock' => '150'],
                    ['option1' => 'Red', 'retail_price' => '30', 'cost_price' => '20', 'opening_stock' => '0'],
                ],
                'packs' => [['unit_id' => $unit('Box'), 'factor' => '10', 'retail_price' => '280', 'wholesale_price' => '250']],
            ]);

            $product([
                'name' => 'Chart paper', 'category_id' => $category('Chart & Craft Papers', 'Chart paper'), 'base_unit_id' => $unit('Sheet'),
                'has_options' => true, 'options' => [['name' => 'Colour']],
                'variants' => collect(['White', 'Pink', 'Yellow', 'Sky blue'])->map(fn ($colour) => [
                    'option1' => $colour, 'retail_price' => '25', 'cost_price' => '15', 'opening_stock' => '100',
                ])->all(),
                'packs' => [['unit_id' => $unit('Packet'), 'factor' => '10', 'retail_price' => '220']],
            ]);

            $product([
                'name' => 'A4 printing paper 70 gsm', 'category_id' => $category('Chart & Craft Papers', 'Printing paper'), 'brand' => 'Noor Paper',
                'base_unit_id' => $unit('Sheet'),
                'variants' => [['retail_price' => '3', 'cost_price' => '2.4', 'opening_stock' => '2500', 'low_stock_threshold' => '500']],
                'packs' => [['unit_id' => $unit('Ream'), 'factor' => '500', 'retail_price' => '1450', 'wholesale_price' => '1350']],
            ]);

            $geometry = $product([
                'name' => 'Geometry box (standard)', 'category_id' => $category('Geometry, Art & Lab', 'Geometry boxes'), 'brand' => 'Roshan',
                'variants' => [['retail_price' => '450', 'cost_price' => '300', 'opening_stock' => '3']],
            ]);

            $product([
                'name' => 'Book covering (per book)', 'category_id' => $services->id, 'track_stock' => false,
                'variants' => [['retail_price' => '40']],
            ]);

            // Two damaged registers, written off
            $doubleLine = $register->variants->firstWhere('option1', 'Double line');
            $this->recordAdjustment->handle(AdjustmentReason::OUT, AdjustmentReason::Damaged, [
                ['product_unit_id' => $doubleLine->units->firstWhere('is_base', true)->id, 'quantity' => '2', 'note' => 'Water damage'],
            ], 'Found in the store room after the rain');

            // Schools and a Class 5 set
            $greenValley = Customer::create(['type' => CustomerType::School, 'name' => 'Green Valley School', 'contact_person' => 'Mrs. Ayesha Malik', 'phone' => '042 3570 1122', 'city' => 'Lahore']);
            Customer::create(['type' => CustomerType::School, 'name' => 'Sunrise Grammar School', 'contact_person' => 'Mr. Kamran Ali', 'city' => 'Lahore']);

            $set = ClassSet::create([
                'academic_session_id' => AcademicSession::current()->id,
                'school_id' => $greenValley->id,
                'grade_id' => $grade('Class 5'),
            ]);

            $items = [
                [$books['Crescent English Reader 5']->variants->first(), 1, false],
                [$books['Lyceum Mathematics 5']->variants->first(), 1, false],
                [$books['Indus Urdu Kitab 5']->variants->first(), 1, false],
                [$books['Bright Science 5']->variants->first(), 1, false],
                [$register->variants->firstWhere('option1', 'Single line'), 4, false],
                [$pens->variants->firstWhere('option1', 'Blue'), 2, false],
                [$geometry->variants->first(), 1, true],
            ];
            foreach ($items as $order => [$variant, $quantity, $optional]) {
                $set->items()->create(['variant_id' => $variant->id, 'quantity' => $quantity, 'is_optional' => $optional, 'sort_order' => $order]);
            }

            // Pictures for the till (a real shop uploads photos instead)
            Product::query()->with('variants')->get()->each(function (Product $item) {
                if ($drawing = DemoPictures::product($item->name)) {
                    ProductImages::putDrawing($item, $drawing);
                }
                foreach ($item->variants as $variant) {
                    if ($drawing = DemoPictures::variant($item->name, (string) $variant->option1)) {
                        ProductImages::putDrawing($variant, $drawing);
                    }
                }
            });
        });
    }
}
