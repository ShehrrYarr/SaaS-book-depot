<?php

namespace App\Livewire\Shop\Catalog\Products;

use App\Models\Brand;
use App\Models\Category;
use App\Models\ClassSetItem;
use App\Models\Grade;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Services\Catalog\ProductImages;
use App\Services\Catalog\SaveProduct;
use App\Support\Audit;
use App\Support\Decimal;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Add or edit an item with its variants, packs and prices (permission:
 * products.manage). Property names match SaveProduct's input, so its
 * validation errors appear on the right fields. Cost prices are left out
 * entirely for staff without products.view-cost.
 *
 * Pictures (optional): one for the item, and one per variant where it looks
 * different (the red pen). They're stored after the item is saved, through
 * ProductImages; variant pictures are matched to the saved variants by row
 * order, which SaveProduct keeps as sort_order.
 */
#[Layout('layouts::app', ['area' => 'shop'])]
class Form extends Component
{
    use WithFileUploads;

    private const FILLABLE_COLUMNS = ['cost_price', 'retail_price', 'wholesale_price', 'school_price', 'low_stock_threshold'];

    private const DEFAULT_SUBJECTS = [
        'English', 'Urdu', 'Mathematics', 'General Science', 'Islamiat', 'Social Studies', 'Pakistan Studies',
        'Computer Science', 'General Knowledge', 'Nazra Quran', 'Arabic', 'Physics', 'Chemistry', 'Biology', 'Art & Drawing',
    ];

    public ?Product $product = null;

    public string $name = '';

    public string $category_id = '';

    public string $brand = '';

    public string $grade_id = '';

    public string $subject = '';

    public string $edition = '';

    public string $isbn = '';

    public string $description = '';

    public string $base_unit_id = '';

    public string $tax_rate = '';

    public bool $track_stock = true;

    public bool $is_active = true;

    public bool $has_options = false;

    /** @var list<array{name: string, values: string}> */
    public array $options = [];

    /** @var list<array<string, mixed>> */
    public array $variants = [];

    /** @var list<array<string, mixed>> */
    public array $packs = [];

    public bool $showLevelPrices = false;

    /** A new picture for the item (a Livewire temporary upload). */
    public $picture = null;

    public bool $removePicture = false;

    /** @var array<string, mixed> new variant pictures, by variant row key */
    public array $variantPictures = [];

    /** @var list<string> variant rows whose own picture is taken off */
    public array $removedVariantPictures = [];

    public function mount(?Product $product = null): void
    {
        if ($product?->exists) {
            $this->product = $product;
            $this->fillFromProduct($product);

            return;
        }

        $this->base_unit_id = (string) (Unit::query()->where('name', 'Piece')->value('id') ?? Unit::query()->ordered()->value('id') ?? '');

        $category = (int) request()->query('category');
        if ($category && Category::query()->whereKey($category)->exists()) {
            $this->category_id = (string) $category;
        }

        $this->variants = [$this->blankVariant()];
    }

    public function updatedHasOptions(bool $on): void
    {
        $this->resetErrorBag('has_options');

        if ($on) {
            if ($this->options === []) {
                $this->options = [['name' => Product::OPTION_SUGGESTIONS[0], 'values' => '']];
            }

            return;
        }

        if (count($this->variants) > 1) {
            $this->has_options = true;
            $this->addError('has_options', 'Remove the extra variants first: an item without options has only one.');

            return;
        }

        $this->options = [];
        $this->variants[0] = array_merge($this->variants[0], ['option1' => '', 'option2' => '', 'option3' => '']);
    }

    public function addOption(): void
    {
        if (count($this->options) >= Product::MAX_OPTIONS) {
            return;
        }

        $used = array_map('mb_strtolower', array_column($this->options, 'name'));
        $suggestion = collect(Product::OPTION_SUGGESTIONS)->first(fn ($name) => ! in_array(mb_strtolower($name), $used, true)) ?? '';
        $this->options[] = ['name' => $suggestion, 'values' => ''];
    }

    public function removeOption(int $index): void
    {
        if (! isset($this->options[$index]) || count($this->options) <= 1) {
            return;
        }

        unset($this->options[$index]);
        $this->options = array_values($this->options);

        // The removed option's values go; later options shift into its place.
        foreach ($this->variants as $i => $row) {
            $values = [$row['option1'], $row['option2'], $row['option3']];
            unset($values[$index]);
            [$this->variants[$i]['option1'], $this->variants[$i]['option2'], $this->variants[$i]['option3']] = array_pad(array_values($values), 3, '');
        }
    }

    /** Adds a variant for every combination of option values that isn't listed yet. */
    public function generateVariants(): void
    {
        $this->resetErrorBag();
        $lists = [];

        foreach ($this->options as $i => $option) {
            $values = collect(explode(',', (string) $option['values']))
                ->map(fn ($value) => trim($value))->filter()
                ->unique(fn ($value) => mb_strtolower($value))->values()->all();

            if (trim((string) $option['name']) === '') {
                $this->addError("options.$i.name", 'Name this option, e.g. Size.');
            } elseif ($values === []) {
                $this->addError("options.$i.values", 'List its values, separated by commas.');
            }

            $lists[] = $values;
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        $combinations = [[]];
        foreach ($lists as $values) {
            $combinations = collect($combinations)->flatMap(fn ($combo) => array_map(fn ($value) => [...$combo, $value], $values))->all();
        }

        if (count($combinations) > SaveProduct::MAX_VARIANTS) {
            $this->addError('options', 'That makes '.count($combinations).' variants; an item can have at most '.SaveProduct::MAX_VARIANTS.'.');

            return;
        }

        $count = count($lists);
        $key = fn (array $values) => mb_strtolower(implode('|', array_map('trim', array_slice($values, 0, $count))));
        $template = $this->variants[0] ?? $this->blankVariant();
        $rows = $this->variants;

        // Switching a simple item to options: its one row becomes the first combination.
        $adoptFirstRow = count($rows) === 1 && trim($rows[0]['option1'].$rows[0]['option2'].$rows[0]['option3']) === '';
        if ($adoptFirstRow) {
            $rows = [];
        }

        $listed = collect($rows)->map(fn ($row) => $key([$row['option1'], $row['option2'], $row['option3']]))->flip();
        $added = 0;

        foreach ($combinations as $combo) {
            if ($listed->has($key($combo))) {
                continue;
            }

            [$o1, $o2, $o3] = array_pad($combo, 3, '');

            if ($adoptFirstRow) {
                $rows[] = array_merge($template, ['option1' => $o1, 'option2' => $o2, 'option3' => $o3]);
                $adoptFirstRow = false;
                $added++;

                continue;
            }

            $rows[] = $this->blankVariant(array_merge(
                array_intersect_key($template, array_flip(self::FILLABLE_COLUMNS)),
                ['option1' => $o1, 'option2' => $o2, 'option3' => $o3],
            ));
            $added++;
        }

        $this->variants = array_values($rows);
        $this->dispatch('toast', message: $added > 0 ? "Added {$added} variant(s). Check their prices." : 'Every combination is already listed.');
    }

    public function addVariant(): void
    {
        $this->variants[] = $this->blankVariant(array_intersect_key($this->variants[0] ?? [], array_flip(self::FILLABLE_COLUMNS)));
    }

    public function removeVariant(int $index): void
    {
        $row = $this->variants[$index] ?? null;

        if ($row === null || count($this->variants) <= 1) {
            return;
        }

        if ($row['in_use']) {
            $this->dispatch('toast', message: 'This variant has stock history, so it can’t be deleted. Switch it off instead.', type: 'warning');

            return;
        }

        unset($this->variants[$index]);
        $this->variants = array_values($this->variants);
    }

    /** Copies the first row's value of a column to every variant. */
    public function fillDown(string $field): void
    {
        if (! in_array($field, self::FILLABLE_COLUMNS, true) || ! isset($this->variants[0])) {
            return;
        }

        foreach (array_keys($this->variants) as $i) {
            $this->variants[$i][$field] = $this->variants[0][$field];
        }
    }

    public function addPack(): void
    {
        if (count($this->packs) < SaveProduct::MAX_PACKS) {
            $this->packs[] = ['key' => Str::random(8), 'unit_id' => '', 'factor' => '', 'barcode' => '', 'retail_price' => '', 'wholesale_price' => '', 'school_price' => ''];
        }
    }

    public function removePack(int $index): void
    {
        unset($this->packs[$index]);
        $this->packs = array_values($this->packs);
    }

    /** Choosing a pack fills in its usual size and a suggested price (size × retail price). */
    public function updatedPacks(mixed $value, string $key): void
    {
        [$index, $field] = array_pad(explode('.', $key, 2), 2, null);

        if (! isset($this->packs[$index]) || ! in_array($field, ['unit_id', 'factor'], true)) {
            return;
        }

        if ($field === 'unit_id' && $this->packs[$index]['factor'] === '') {
            $factor = Unit::query()->whereKey((int) $value)->value('default_factor');
            if ($factor !== null) {
                $this->packs[$index]['factor'] = Decimal::trim($factor);
            }
        }

        $factor = $this->packs[$index]['factor'];
        $retail = $this->variants[0]['retail_price'] ?? '';
        if ($this->packs[$index]['retail_price'] === '' && is_numeric($factor) && is_numeric($retail) && $factor > 1) {
            $this->packs[$index]['retail_price'] = Decimal::trim(Decimal::round(Decimal::mul($factor, $retail), 2));
        }
    }

    public function updatedPicture(): void
    {
        $this->removePicture = false;
        $this->validateOnly('picture', ['picture' => ['nullable', ...ProductImages::RULES]], [], ['picture' => 'picture']);
    }

    public function clearPicture(): void
    {
        $this->picture = null;
        $this->removePicture = (bool) $this->product?->image_path;
        $this->resetErrorBag('picture');
    }

    public function updatedVariantPictures(mixed $value, string $key): void
    {
        $this->removedVariantPictures = array_values(array_diff($this->removedVariantPictures, [$key]));
        $this->validateOnly("variantPictures.{$key}", ["variantPictures.{$key}" => ['nullable', ...ProductImages::RULES]], [], ["variantPictures.{$key}" => 'picture']);
    }

    public function clearVariantPicture(string $key): void
    {
        unset($this->variantPictures[$key]);
        $this->resetErrorBag("variantPictures.{$key}");
        $row = collect($this->variants)->firstWhere('key', $key);
        if ($row && ($row['image_url'] ?? null) && ! in_array($key, $this->removedVariantPictures, true)) {
            $this->removedVariantPictures[] = $key;
        }
    }

    public function save(SaveProduct $saver): void
    {
        $this->validate(
            ['picture' => ['nullable', ...ProductImages::RULES], 'variantPictures.*' => ['nullable', ...ProductImages::RULES]],
            [],
            ['picture' => 'picture', 'variantPictures.*' => 'picture'],
        );

        $isNew = $this->product === null;
        $before = $isNew ? collect() : $this->product->variants()->whereNotNull('image_path')->pluck('image_path', 'id');
        $product = $saver->handle($this->product, $this->formData(), $this->canSeeCost());
        $problem = $this->savePictures($product, $before, $isNew);

        session()->flash('toast', $problem
            ? ['message' => ($isNew ? 'Added ' : 'Saved ').$product->name.', but not its picture. '.$problem, 'type' => 'warning']
            : ['message' => ($isNew ? 'Added ' : 'Saved ').$product->name.'.']);
        $this->redirectRoute('shop.products.show', ['product' => $product], navigate: true);
    }

    /** Stores, replaces or removes the pictures; returns what went wrong, if anything. */
    private function savePictures(Product $product, Collection $before, bool $isNew): ?string
    {
        $changed = false;
        $problem = null;

        try {
            if ($this->picture) {
                ProductImages::replace($product, $this->picture);
                $changed = true;
            } elseif ($this->removePicture) {
                ProductImages::remove($product);
                $changed = true;
            }
        } catch (InvalidArgumentException $e) {
            $problem = $e->getMessage();
        }

        $saved = $product->variants->keyBy('sort_order');
        foreach (array_values($this->variants) as $index => $row) {
            $variant = $saved[$index] ?? null;
            if (! $variant) {
                continue;
            }

            try {
                if ($file = $this->variantPictures[$row['key']] ?? null) {
                    ProductImages::replace($variant, $file);
                    $changed = true;
                } elseif (in_array($row['key'], $this->removedVariantPictures, true)) {
                    ProductImages::remove($variant);
                    $changed = true;
                }
            } catch (InvalidArgumentException $e) {
                $problem ??= $e->getMessage();
            }
        }

        // Variants the save removed take their pictures with them.
        $before->except($product->variants->pluck('id')->all())->each(fn (string $path) => ProductImages::delete($path));

        if ($changed && ! $isNew) {
            Audit::record('product.updated', "Changed the pictures of {$product->name}", $product, ['fields' => ['pictures']]);
        }

        return $problem;
    }

    private function formData(): array
    {
        return [
            'name' => $this->name,
            'category_id' => $this->category_id,
            'brand' => $this->brand,
            'grade_id' => $this->grade_id,
            'subject' => $this->subject,
            'edition' => $this->edition,
            'isbn' => $this->isbn,
            'description' => $this->description,
            'base_unit_id' => $this->base_unit_id,
            'tax_rate' => $this->tax_rate,
            'track_stock' => $this->track_stock,
            'is_active' => $this->is_active,
            'has_options' => $this->has_options,
            'options' => $this->has_options ? array_map(fn ($option) => ['name' => $option['name']], $this->options) : [],
            'variants' => $this->variants,
            'packs' => $this->packs,
        ];
    }

    private function fillFromProduct(Product $product): void
    {
        $product->load(['variants.units', 'variants.stockLevels', 'brand']);
        $trim = fn ($value) => $value === null ? '' : Decimal::trim($value);

        $this->name = $product->name;
        $this->category_id = (string) $product->category_id;
        $this->brand = (string) $product->brand?->name;
        $this->grade_id = (string) $product->grade_id;
        $this->subject = (string) $product->subject;
        $this->edition = (string) $product->edition;
        $this->isbn = (string) $product->isbn;
        $this->description = (string) $product->description;
        $this->base_unit_id = (string) $product->base_unit_id;
        $this->tax_rate = $trim($product->tax_rate);
        $this->track_stock = $product->track_stock;
        $this->is_active = $product->is_active;
        $this->has_options = $product->hasOptions();

        $this->options = collect($product->optionNames())->map(fn (string $name, int $i) => [
            'name' => $name,
            'values' => $product->variants->pluck('option'.($i + 1))->filter()->unique()->implode(', '),
        ])->all();

        $variantIds = $product->variants->pluck('id');
        $inUse = StockMovement::query()->whereIn('variant_id', $variantIds)->distinct()->pluck('variant_id')
            ->merge(ClassSetItem::query()->whereIn('variant_id', $variantIds)->distinct()->pluck('variant_id'))
            ->unique();
        $withCost = $this->canSeeCost();

        $this->variants = $product->variants->map(function ($variant) use ($trim, $inUse, $withCost) {
            $base = $variant->units->firstWhere('is_base', true);

            return $this->blankVariant([
                'id' => $variant->id,
                'option1' => (string) $variant->option1,
                'option2' => (string) $variant->option2,
                'option3' => (string) $variant->option3,
                'sku' => $variant->sku,
                'barcode' => (string) $base?->barcode,
                'cost_price' => $withCost ? $trim($variant->cost_price) : '',
                'retail_price' => $trim($base?->retail_price),
                'wholesale_price' => $trim($base?->wholesale_price),
                'school_price' => $trim($base?->school_price),
                'low_stock_threshold' => $trim($variant->low_stock_threshold),
                'is_active' => $variant->is_active,
                'image_url' => $variant->image_path ? $variant->imageUrl() : null,
                'in_use' => $inUse->contains($variant->id),
                'on_hand' => Decimal::trim($variant->onHand()),
            ]);
        })->all();

        $first = $product->variants->first();
        $this->packs = $first ? $first->units->where('is_base', false)->map(fn ($unit) => [
            'key' => Str::random(8),
            'unit_id' => (string) $unit->unit_id,
            'factor' => $trim($unit->factor),
            'barcode' => (string) $unit->barcode,
            'retail_price' => $trim($unit->retail_price),
            'wholesale_price' => $trim($unit->wholesale_price),
            'school_price' => $trim($unit->school_price),
        ])->values()->all() : [];

        $this->showLevelPrices = collect($this->variants)->merge($this->packs)
            ->contains(fn ($row) => $row['wholesale_price'] !== '' || $row['school_price'] !== '');
    }

    private function blankVariant(array $overrides = []): array
    {
        return array_merge([
            'key' => Str::random(8), 'id' => null, 'option1' => '', 'option2' => '', 'option3' => '', 'sku' => '', 'barcode' => '',
            'cost_price' => '', 'retail_price' => '', 'wholesale_price' => '', 'school_price' => '', 'low_stock_threshold' => '',
            'opening_stock' => '', 'is_active' => true, 'image_url' => null, 'in_use' => false, 'on_hand' => null,
        ], $overrides);
    }

    private function canSeeCost(): bool
    {
        return (bool) Auth::guard('web')->user()?->can('products.view-cost');
    }

    public function render(): View
    {
        $units = Unit::query()->ordered()->get();

        return view('livewire.shop.catalog.products.form', [
            'categories' => Category::tree(),
            'units' => $units,
            'baseUnit' => $units->firstWhere('id', (int) $this->base_unit_id),
            'grades' => Grade::query()->ordered()->get(),
            'brands' => Brand::query()->orderBy('name')->pluck('name'),
            'subjects' => Product::query()->whereNotNull('subject')->distinct()->pluck('subject')
                ->merge(self::DEFAULT_SUBJECTS)->unique()->sort()->values(),
            'optionNames' => $this->has_options ? array_map(fn ($option) => trim($option['name']) ?: 'Option', $this->options) : [],
            'canSeeCost' => $this->canSeeCost(),
            'shopThreshold' => CurrentShop::getOrFail()->lowStockThreshold(),
        ])->title($this->product ? 'Edit '.$this->product->name : 'New item');
    }
}
