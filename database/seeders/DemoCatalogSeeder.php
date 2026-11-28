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
use App\Models\ProductVariant;
use App\Models\Shop;
use App\Models\Unit;
use App\Services\Catalog\ProductCodes;
use App\Services\Catalog\ProductImages;
use App\Services\Catalog\SaveProduct;
use App\Services\Inventory\RecordAdjustment;
use App\Support\Tenancy\CurrentShop;

/**
 * A fictional catalog for a demo shop. seed() lays down the core the other
 * demo seeders rely on (Class 5 textbooks, a register sold by the piece and
 * the dozen, a uniform in sizes, pens by colour, paper by the ream, a
 * service, two schools and a Class 5 set), then seedShelves() fills the rest
 * of a depot's shelves to about 65 items with three more class sets.
 * Publishers, brands and schools are made up. Every item gets a drawn
 * picture (DemoPictures), and items sold in colours one per colour.
 *
 * seedShelves() and drawPictures() skip what's already there, so they can
 * also top up an existing demo shop.
 */
class DemoCatalogSeeder
{
    public function __construct(
        private readonly SaveProduct $saveProduct,
        private readonly RecordAdjustment $recordAdjustment,
    ) {}

    public function seed(Shop $shop): void
    {
        $this->seedCore($shop);
        $this->seedShelves($shop);
        $this->drawPictures($shop);
    }

    private function seedCore(Shop $shop): void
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
        });
    }

    /** The rest of a depot's shelves, and class sets for Class 4, Class 6 and a second school. */
    public function seedShelves(Shop $shop): void
    {
        CurrentShop::runAs($shop, function () {
            $category = fn (string $parent, ?string $child = null) => $child === null
                ? Category::query()->whereNull('parent_id')->where('name', $parent)->value('id')
                : Category::query()->where('name', $child)->whereHas('parent', fn ($q) => $q->where('name', $parent))->value('id');
            $topCategory = fn (string $name, string $code, int $order) => Category::query()->whereNull('parent_id')->where('name', $name)->value('id')
                ?? Category::create(['name' => $name, 'code' => $code, 'sort_order' => $order])->id;
            $unit = fn (string $name) => Unit::query()->where('name', $name)->value('id');
            $grade = fn (string $name) => Grade::query()->where('name', $name)->value('id');
            $isbn = fn (string $twelve) => $twelve.ProductCodes::ean13CheckDigit($twelve);
            $dozen = fn (string $retail, ?string $wholesale = null) => [['unit_id' => $unit('Dozen'), 'factor' => '12', 'retail_price' => $retail, 'wholesale_price' => $wholesale]];
            $box = fn (string $factor, string $retail, ?string $wholesale = null) => [['unit_id' => $unit('Box'), 'factor' => $factor, 'retail_price' => $retail, 'wholesale_price' => $wholesale]];

            $product = function (array $data) use ($unit) {
                if (Product::query()->where('name', $data['name'])->exists()) {
                    return;
                }
                $this->saveProduct->handle(null, $data + [
                    'base_unit_id' => $unit('Piece'), 'track_stock' => true, 'is_active' => true, 'has_options' => false, 'options' => [], 'packs' => [],
                ]);
            };
            $item = fn (string $name, ?int $categoryId, ?string $brand, string $retail, ?string $wholesale, string $cost, string $stock, array $more = []) => $product(array_replace([
                'name' => $name,
                'category_id' => $categoryId,
                'brand' => (string) $brand,
                'variants' => [['retail_price' => $retail, 'wholesale_price' => $wholesale, 'cost_price' => $cost, 'opening_stock' => $stock]],
            ], $more));
            /** @param  array<string, string>  $stock  by colour */
            $colours = fn (string $name, ?int $categoryId, ?string $brand, array $stock, string $retail, ?string $wholesale, string $cost) => $product([
                'name' => $name,
                'category_id' => $categoryId,
                'brand' => (string) $brand,
                'has_options' => true,
                'options' => [['name' => 'Colour']],
                'variants' => collect($stock)->map(fn (string $onHand, string $colour) => [
                    'option1' => $colour, 'retail_price' => $retail, 'wholesale_price' => $wholesale, 'cost_price' => $cost, 'opening_stock' => $onHand,
                ])->values()->all(),
            ]);

            // Textbooks for other classes, and reference books
            foreach ([
                ['Crescent English Reader 4', 'Primary (1–5)', 'Crescent Press', 'Class 4', 'English', '890', '700', '32', '978969000105'],
                ['Lyceum Mathematics 4', 'Primary (1–5)', 'Lyceum Publishers', 'Class 4', 'Mathematics', '1080', '860', '28', '978969000106'],
                ['Indus Urdu Kitab 4', 'Primary (1–5)', 'Indus Books', 'Class 4', 'Urdu', '450', '355', '30', '978969000107'],
                ['Bright Science 4', 'Primary (1–5)', 'Bright Minds Publishing', 'Class 4', 'General Science', '840', '660', '24', '978969000108'],
                ['Crescent English Reader 6', 'Middle (6–8)', 'Crescent Press', 'Class 6', 'English', '980', '780', '26', '978969000109'],
                ['Lyceum Mathematics 6', 'Middle (6–8)', 'Lyceum Publishers', 'Class 6', 'Mathematics', '1240', '990', '22', '978969000110'],
                ['Indus Urdu Kitab 6', 'Middle (6–8)', 'Indus Books', 'Class 6', 'Urdu', '520', '410', '26', '978969000111'],
                ['Bright Science 6', 'Middle (6–8)', 'Bright Minds Publishing', 'Class 6', 'General Science', '960', '760', '5', '978969000112'],
                ['Crescent English Grammar 5', 'Primary (1–5)', 'Crescent Press', 'Class 5', 'English', '560', '440', '35', '978969000113'],
                ['Horizon Social Studies 5', 'Primary (1–5)', 'Horizon Books', 'Class 5', 'Social Studies', '640', '500', '30', '978969000114'],
                ['Noor Islamiat 5', 'Primary (1–5)', 'Noor Publications', 'Class 5', 'Islamiat', '380', '300', '34', '978969000115'],
                ['Byte Computer Studies 5', 'Primary (1–5)', 'Byte Press', 'Class 5', 'Computer Science', '720', '560', '18', '978969000116'],
                ['Bright General Knowledge 5', 'Primary (1–5)', 'Bright Minds Publishing', 'Class 5', 'General Knowledge', '420', '330', '20', '978969000117'],
                ['Horizon Pakistan Studies 9', 'Matric (9–10)', 'Horizon Books', 'Class 9', 'Pakistan Studies', '610', '480', '15', '978969000118'],
                ['Lyceum Physics 9', 'Matric (9–10)', 'Lyceum Publishers', 'Class 9', 'Physics', '980', '780', '12', '978969000119'],
                ['Lyceum Chemistry 9', 'Matric (9–10)', 'Lyceum Publishers', 'Class 9', 'Chemistry', '960', '760', '12', '978969000120'],
                ['Lyceum Biology 9', 'Matric (9–10)', 'Lyceum Publishers', 'Class 9', 'Biology', '990', '790', '4', '978969000121'],
                ['Crescent Junior Dictionary', 'Dictionaries', 'Crescent Press', null, 'English', '1450', '1150', '10', '978969000122'],
                ['Horizon Student Atlas', 'Dictionaries', 'Horizon Books', null, 'Social Studies', '1150', '900', '8', '978969000123'],
            ] as [$name, $level, $publisher, $class, $subject, $retail, $cost, $stock, $isbnBase]) {
                $product([
                    'name' => $name, 'category_id' => $category('Textbooks', $level), 'brand' => $publisher,
                    'grade_id' => $class ? $grade($class) : null, 'subject' => $subject, 'edition' => '2026', 'isbn' => $isbn($isbnBase),
                    'variants' => [['retail_price' => $retail, 'school_price' => (string) round($retail * 0.9), 'cost_price' => $cost, 'opening_stock' => $stock, 'low_stock_threshold' => '6']],
                ]);
            }

            // Copies and diaries
            $item('Exercise book 80 pages', $category('Notebooks & Registers', 'Exercise books'), 'Noor Paper', '60', '52', '40', '300', ['packs' => $dozen('660', '600')]);
            $item('Exercise book 120 pages', $category('Notebooks & Registers', 'Exercise books'), 'Noor Paper', '90', '80', '62', '180', ['packs' => $dozen('1000', '920')]);
            $item('Four-line English copy', $category('Notebooks & Registers', 'Exercise books'), 'Noor Paper', '55', null, '38', '120');
            $item('Urdu khushkhati copy', $category('Notebooks & Registers', 'Exercise books'), 'Noor Paper', '55', null, '38', '90');
            $item('Drawing copy (A4)', $category('Notebooks & Registers', 'Drawing & practical books'), 'Noor Paper', '120', '105', '85', '60');
            $item('Graph copy (A4)', $category('Notebooks & Registers', 'Drawing & practical books'), 'Noor Paper', '110', '95', '78', '50');
            $item('Biology practical notebook', $category('Notebooks & Registers', 'Drawing & practical books'), 'Noor Paper', '150', null, '105', '30');
            $item('School diary 2026', $category('Notebooks & Registers', 'Diaries & planners'), 'Noor Paper', '250', null, '170', '45');

            // Pencils, markers, erasers
            $item('HB pencil', $category('Pens & Pencils', 'Pencils'), 'Roshan', '15', '12', '9', '400', ['packs' => $box('12', '170', '140')]);
            $item('Colour pencils (12)', $category('Pens & Pencils', 'Pencils'), 'Roshan', '280', '250', '195', '40');
            $colours('Gel pen', $category('Pens & Pencils', 'Gel pens'), 'Roshan', ['Blue' => '120', 'Black' => '90'], '50', '44', '32');
            $colours('Permanent marker', $category('Pens & Pencils', 'Markers & highlighters'), 'Roshan', ['Black' => '48', 'Blue' => '36', 'Red' => '24'], '90', '80', '60');
            $colours('Highlighter', $category('Pens & Pencils', 'Markers & highlighters'), 'Roshan', ['Yellow' => '40', 'Green' => '25', 'Pink' => '25', 'Orange' => '3'], '80', '70', '52');
            $item('Eraser (white)', $category('Pens & Pencils', 'Erasers & sharpeners'), 'Roshan', '15', '12', '8', '250', ['packs' => $box('20', '280', '230')]);
            $item('Sharpener (metal)', $category('Pens & Pencils', 'Erasers & sharpeners'), 'Roshan', '20', '17', '12', '180', ['packs' => $box('24', '420', '360')]);

            // Geometry, art and lab
            $item('Ruler 30 cm', $category('Geometry, Art & Lab', 'Geometry boxes'), 'Roshan', '60', '50', '38', '80');
            $item('Wax crayons (16)', $category('Geometry, Art & Lab', 'Colours & paints'), 'Rainbow', '220', '195', '150', '35');
            $item('Watercolour paint set (12)', $category('Geometry, Art & Lab', 'Colours & paints'), 'Rainbow', '350', '310', '240', '22');
            $item('Poster colours (6 jars)', $category('Geometry, Art & Lab', 'Colours & paints'), 'Rainbow', '420', '380', '290', '18');
            $item('Glue stick', $category('Geometry, Art & Lab', 'Art supplies'), 'Rainbow', '90', '80', '60', '60');
            $item('Scissors (child safe)', $category('Geometry, Art & Lab', 'Art supplies'), 'Rainbow', '150', '130', '95', '30');
            $item('Sketchbook (A4)', $category('Geometry, Art & Lab', 'Art supplies'), 'Noor Paper', '300', '270', '200', '25');
            $item('Paint brush set (6)', $category('Geometry, Art & Lab', 'Art supplies'), 'Rainbow', '250', '220', '160', '20');
            $item('Calculator (basic)', $category('Geometry, Art & Lab', 'Calculators'), 'Hisaab', '650', '590', '460', '14');

            // Files and office
            $office = $topCategory('Files & Office', 'OFC', 80);
            $item('Stapler (No. 10)', $office, 'Roshan', '450', '400', '310', '12');
            $item('Clip file (A4)', $office, null, '180', '160', '120', '40');
            $colours('Document bag (zip)', $office, null, ['Blue' => '30', 'Pink' => '20', 'Clear' => '40'], '120', '105', '75');

            // Bags and bottles
            $bags = $topCategory('Bags & Bottles', 'BAG', 85);
            $colours('School bag', $bags, 'Al-Noor', ['Navy' => '8', 'Red' => '5', 'Black' => '6'], '2400', '2150', '1650');
            $colours('Water bottle (750 ml)', $bags, null, ['Blue' => '12', 'Pink' => '10', 'Green' => '8'], '450', '400', '300');
            $colours('Lunch box', $bags, null, ['Blue' => '9', 'Pink' => '7'], '550', '490', '380');

            // Uniforms
            $product([
                'name' => 'School trousers (grey)', 'category_id' => $category('Uniforms', 'Trousers & skirts'), 'brand' => 'Al-Noor Uniforms',
                'has_options' => true, 'options' => [['name' => 'Size']],
                'variants' => collect(['22', '24', '26', '28', '30'])->map(fn ($size) => [
                    'option1' => $size, 'retail_price' => $size <= 26 ? '800' : '900', 'cost_price' => $size <= 26 ? '520' : '580',
                    'opening_stock' => '8', 'low_stock_threshold' => '3',
                ])->all(),
            ]);
            $product([
                'name' => 'School sweater (navy)', 'category_id' => $category('Uniforms', 'Sweaters & blazers'), 'brand' => 'Al-Noor Uniforms',
                'has_options' => true, 'options' => [['name' => 'Size']],
                'variants' => collect(['24', '26', '28', '30', '32'])->map(fn ($size) => [
                    'option1' => $size, 'retail_price' => $size <= 28 ? '1200' : '1350', 'cost_price' => $size <= 28 ? '820' : '900',
                    'opening_stock' => $size === '28' ? '2' : '6', 'low_stock_threshold' => '3',
                ])->all(),
            ]);
            $item('School tie', $category('Uniforms', 'Ties, belts & badges'), 'Al-Noor Uniforms', '250', '220', '150', '30');
            $item('School socks (white)', $category('Uniforms', 'Socks'), 'Al-Noor Uniforms', '180', '160', '110', '50', ['base_unit_id' => $unit('Pair')]);

            // Paper and cards
            $item('Colour paper packet', $category('Chart & Craft Papers', 'Craft & colour paper'), 'Noor Paper', '150', '130', '95', '40', ['base_unit_id' => $unit('Packet')]);
            $item('Flash cards (A–Z)', $category('Cards', 'Flash cards'), 'Bright Minds Publishing', '350', '310', '230', '15');

            // More class sets: Green Valley's Class 4 and 6, and Sunrise Grammar's Class 5
            $variant = fn (string $name, ?string $option = null) => ProductVariant::query()
                ->whereHas('product', fn ($q) => $q->where('name', $name))
                ->when($option, fn ($q) => $q->where('option1', $option))
                ->orderBy('sort_order')->first();
            $session = AcademicSession::current();
            $sets = [
                ['Green Valley School', 'Class 4', [
                    ['Crescent English Reader 4', null, 1, false], ['Lyceum Mathematics 4', null, 1, false], ['Indus Urdu Kitab 4', null, 1, false],
                    ['Bright Science 4', null, 1, false], ['Exercise book 80 pages', null, 6, false], ['HB pencil', null, 4, false],
                    ['Eraser (white)', null, 2, false], ['Colour pencils (12)', null, 1, true],
                ]],
                ['Green Valley School', 'Class 6', [
                    ['Crescent English Reader 6', null, 1, false], ['Lyceum Mathematics 6', null, 1, false], ['Indus Urdu Kitab 6', null, 1, false],
                    ['Bright Science 6', null, 1, false], ['Exercise book 120 pages', null, 6, false], ['Gel pen', 'Blue', 2, false],
                    ['Geometry box (standard)', null, 1, false], ['Crescent Junior Dictionary', null, 1, true],
                ]],
                ['Sunrise Grammar School', 'Class 5', [
                    ['Crescent English Reader 5', null, 1, false], ['Crescent English Grammar 5', null, 1, false], ['Lyceum Mathematics 5', null, 1, false],
                    ['Indus Urdu Kitab 5', null, 1, false], ['Bright Science 5', null, 1, false], ['Horizon Social Studies 5', null, 1, false],
                    ['Noor Islamiat 5', null, 1, false], ['Byte Computer Studies 5', null, 1, true], ['Exercise book 80 pages', null, 8, false],
                ]],
            ];
            foreach ($sets as [$schoolName, $class, $lines]) {
                $school = Customer::query()->where('name', $schoolName)->first();
                $gradeId = $grade($class);
                if (! $school || ! $gradeId || ClassSet::query()->where('academic_session_id', $session->id)->where('school_id', $school->id)->where('grade_id', $gradeId)->exists()) {
                    continue;
                }

                $set = ClassSet::create(['academic_session_id' => $session->id, 'school_id' => $school->id, 'grade_id' => $gradeId]);
                foreach ($lines as $order => [$name, $option, $quantity, $optional]) {
                    if ($found = $variant($name, $option)) {
                        $set->items()->create(['variant_id' => $found->id, 'quantity' => $quantity, 'is_optional' => $optional, 'sort_order' => $order]);
                    }
                }
            }
        });
    }

    /** A drawn picture for every item (and colour) there's a drawing for; a real shop uploads photos instead. */
    public function drawPictures(Shop $shop): void
    {
        CurrentShop::runAs($shop, function () {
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
