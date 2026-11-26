<?php

namespace App\Services\Catalog;

use App\Enums\StockMovementType;
use App\Models\Brand;
use App\Models\ClassSetItem;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\ProductVariant;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Services\Inventory\StockChange;
use App\Services\Inventory\StockService;
use App\Support\Audit;
use App\Support\Decimal;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Creates or updates a product with its variants, units (base + packs),
 * prices and opening stock. The product form and the Excel import both go
 * through here, so the rules are the same everywhere.
 *
 * Input shape (also the product form's property names, so validation
 * errors land on the right field):
 *   name, category_id, brand (name), grade_id, subject, edition, isbn, description,
 *   base_unit_id, tax_rate, track_stock, is_active, has_options,
 *   options:  [{name}]                       up to 3 option names
 *   variants: [{id?, option1..3, sku, barcode, cost_price, retail_price, wholesale_price,
 *               school_price, low_stock_threshold, opening_stock, is_active}]
 *   packs:    [{unit_id, factor, barcode, retail_price, wholesale_price, school_price}]
 *             applied to every variant (pack barcodes are only editable for single-variant items)
 */
final class SaveProduct
{
    public const MAX_VARIANTS = 200;

    public const MAX_PACKS = 5;

    public function __construct(
        private readonly ProductCodes $codes,
        private readonly StockService $stock,
    ) {}

    /** @throws ValidationException */
    public function handle(?Product $product, array $data, bool $withCost = true): Product
    {
        $data = $this->validate($data, $product);
        $isNew = $product === null;

        return DB::transaction(function () use ($product, $data, $isNew, $withCost) {
            $product ??= new Product;
            $optionNames = $this->optionNames($data);

            $product->fill([
                'name' => trim($data['name']),
                'category_id' => (int) $data['category_id'],
                'brand_id' => Brand::findOrCreateByName($data['brand'] ?? null)?->id,
                'grade_id' => self::blank($data['grade_id'] ?? null),
                'base_unit_id' => (int) $data['base_unit_id'],
                'subject' => self::text($data['subject'] ?? null),
                'edition' => self::text($data['edition'] ?? null),
                'isbn' => Product::normalizeIsbn($data['isbn'] ?? null),
                'description' => self::text($data['description'] ?? null),
                'tax_rate' => self::blank($data['tax_rate'] ?? null),
                'track_stock' => (bool) ($data['track_stock'] ?? true),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'options' => $optionNames ?: null,
            ]);
            $changedFields = array_keys($product->getDirty());
            $product->save();
            $product->load('category.parent');

            $existing = $isNew ? collect() : $product->variants()->with('units')->get()->keyBy('id');
            $singleVariant = count($data['variants']) === 1;
            $keptVariantIds = [];
            $opening = [];

            foreach (array_values($data['variants']) as $index => $row) {
                $variant = filled($row['id'] ?? null) ? $existing->get((int) $row['id']) : null;
                $isNewVariant = $variant === null;
                $variant ??= new ProductVariant(['product_id' => $product->id]);

                $variant->fill([
                    'sku' => self::text($row['sku'] ?? null),
                    'option1' => count($optionNames) >= 1 ? self::text($row['option1'] ?? null) : null,
                    'option2' => count($optionNames) >= 2 ? self::text($row['option2'] ?? null) : null,
                    'option3' => count($optionNames) >= 3 ? self::text($row['option3'] ?? null) : null,
                    'low_stock_threshold' => self::blank($row['low_stock_threshold'] ?? null),
                    'sort_order' => $index,
                    'is_active' => (bool) ($row['is_active'] ?? true),
                ]);
                if ($withCost) {
                    $variant->cost_price = self::blank($row['cost_price'] ?? null);
                }
                // With no stock on hand there's nothing to average yet: the usual cost stands in.
                if (($isNewVariant || $variant->isDirty('cost_price')) && ! Decimal::isPositive($isNewVariant ? 0 : $variant->onHand())) {
                    $variant->avg_cost = $variant->cost_price ?? 0;
                }
                $variant->sku ??= $this->codes->nextSku($product->category);
                $variant->save();
                $keptVariantIds[] = $variant->id;

                $this->syncUnits($product, $variant, $row, $data['packs'] ?? [], $singleVariant, $isNewVariant);

                $openingStock = self::blank($row['opening_stock'] ?? null);
                if ($isNewVariant && $product->track_stock && $openingStock !== null && Decimal::isPositive($openingStock)) {
                    $opening[] = new StockChange($variant->id, Decimal::of($openingStock), $variant->cost_price);
                }
            }

            $removed = $this->removeVariants($existing->except($keptVariantIds));

            $this->stock->apply($opening, StockMovementType::Opening, $product);

            Audit::record(
                $isNew ? 'product.created' : 'product.updated',
                ($isNew ? 'Added product ' : 'Updated product ').$product->name,
                $product,
                array_filter([
                    'fields' => $isNew ? null : $changedFields,
                    'variants' => count($keptVariantIds),
                    'removed_variants' => $removed ?: null,
                ]),
            );

            return $product->fresh(['variants.units.unit', 'category.parent', 'brand', 'grade', 'baseUnit']);
        });
    }

    /**
     * @return array<string, mixed> the validated input
     *
     * @throws ValidationException
     */
    public function validate(array $data, ?Product $product = null): array
    {
        $shopId = CurrentShop::getOrFail()->id;
        $optionCount = count($this->optionNames($data));
        $hasOptions = (bool) ($data['has_options'] ?? false);
        $notThisProduct = fn ($rule) => $product ? $rule->whereNot('product_id', $product->id) : $rule;

        $rules = [
            'name' => ['required', 'string', 'max:160'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('shop_id', $shopId)],
            'brand' => ['nullable', 'string', 'max:100'],
            'grade_id' => ['nullable', 'integer', Rule::exists('grades', 'id')->where('shop_id', $shopId)],
            'subject' => ['nullable', 'string', 'max:60'],
            'edition' => ['nullable', 'string', 'max:40'],
            'isbn' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:2000'],
            'base_unit_id' => ['required', 'integer', Rule::exists('units', 'id')->where('shop_id', $shopId)],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'track_stock' => ['boolean'],
            'is_active' => ['boolean'],
            'has_options' => ['boolean'],
            'options' => ['array', 'max:'.Product::MAX_OPTIONS],
            'options.*.name' => [$hasOptions ? 'required' : 'nullable', 'string', 'max:30', 'distinct:ignore_case'],

            'variants' => ['required', 'array', 'min:1', 'max:'.($hasOptions ? self::MAX_VARIANTS : 1)],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.option1' => [$optionCount >= 1 ? 'required' : 'nullable', 'string', 'max:60'],
            'variants.*.option2' => [$optionCount >= 2 ? 'required' : 'nullable', 'string', 'max:60'],
            'variants.*.option3' => [$optionCount >= 3 ? 'required' : 'nullable', 'string', 'max:60'],
            'variants.*.sku' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9][A-Za-z0-9\-\/\.]*$/', 'distinct:ignore_case',
                $notThisProduct(Rule::unique('product_variants', 'sku')->where('shop_id', $shopId))],
            'variants.*.barcode' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9\-\.]+$/',
                $notThisProduct(Rule::unique('product_units', 'barcode')->where('shop_id', $shopId))],
            'variants.*.cost_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'variants.*.retail_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'variants.*.wholesale_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'variants.*.school_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'variants.*.low_stock_threshold' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'variants.*.opening_stock' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'variants.*.is_active' => ['boolean'],

            'packs' => ['array', 'max:'.self::MAX_PACKS],
            'packs.*.unit_id' => ['required', 'integer', 'distinct', Rule::exists('units', 'id')->where('shop_id', $shopId)],
            'packs.*.factor' => ['required', 'numeric', 'gt:1', 'max:100000'],
            'packs.*.barcode' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9\-\.]+$/',
                $notThisProduct(Rule::unique('product_units', 'barcode')->where('shop_id', $shopId))],
            'packs.*.retail_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'packs.*.wholesale_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'packs.*.school_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ];

        $validator = Validator::make($data, $rules, self::messages(), self::attributes());

        $validator->after(function ($validator) use ($data, $product, $optionCount) {
            $this->checkIsbn($validator, $data);
            $this->checkVariantsBelongToProduct($validator, $data, $product);
            $this->checkOptionCombinations($validator, $data, $optionCount);
            $this->checkBarcodesDistinct($validator, $data);
            $this->checkPackUnits($validator, $data);
            $this->checkStockSensitiveChanges($validator, $data, $product);
        });

        return $validator->validate() + $data;
    }

    /** @return array<string, string> */
    public static function attributes(): array
    {
        return [
            'category_id' => 'category',
            'grade_id' => 'class',
            'base_unit_id' => 'base unit',
            'tax_rate' => 'GST %',
            'isbn' => 'ISBN',
            'options.*.name' => 'option name',
            'variants.*.option1' => 'option value',
            'variants.*.option2' => 'option value',
            'variants.*.option3' => 'option value',
            'variants.*.sku' => 'SKU',
            'variants.*.barcode' => 'barcode',
            'variants.*.cost_price' => 'cost price',
            'variants.*.retail_price' => 'retail price',
            'variants.*.wholesale_price' => 'wholesale price',
            'variants.*.school_price' => 'school price',
            'variants.*.low_stock_threshold' => 'low-stock alert',
            'variants.*.opening_stock' => 'opening stock',
            'packs.*.unit_id' => 'pack unit',
            'packs.*.factor' => 'pack size',
            'packs.*.barcode' => 'pack barcode',
            'packs.*.retail_price' => 'pack retail price',
            'packs.*.wholesale_price' => 'pack wholesale price',
            'packs.*.school_price' => 'pack school price',
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'variants.*.sku.unique' => 'Another item already uses this SKU.',
            'variants.*.sku.distinct' => 'Two variants have the same SKU.',
            'variants.*.sku.regex' => 'Use letters, numbers, dashes, dots or slashes.',
            'variants.*.barcode.unique' => 'Another item already uses this barcode.',
            'packs.*.barcode.unique' => 'Another item already uses this barcode.',
            'variants.*.barcode.regex' => 'Use letters, numbers, dashes or dots.',
            'packs.*.barcode.regex' => 'Use letters, numbers, dashes or dots.',
            'packs.*.unit_id.distinct' => 'This pack is listed twice.',
            'packs.*.factor.gt' => 'A pack holds more than one base unit.',
            'variants.max' => 'An item can have at most '.self::MAX_VARIANTS.' variants.',
        ];
    }

    private function syncUnits(Product $product, ProductVariant $variant, array $row, array $packs, bool $singleVariant, bool $isNewVariant): void
    {
        $current = $isNewVariant ? collect() : $variant->units;
        $packUnitIds = collect($packs)->pluck('unit_id')->map(fn ($id) => (int) $id);

        // Drop removed packs first, so a unit can move between base and pack without a clash.
        $current->reject(fn (ProductUnit $unit) => $unit->is_base || $packUnitIds->contains($unit->unit_id))
            ->each(fn (ProductUnit $unit) => $unit->delete());

        $base = $current->firstWhere('is_base', true)
            ?? new ProductUnit(['product_id' => $product->id, 'variant_id' => $variant->id, 'is_base' => true]);
        $base->fill([
            'unit_id' => $product->base_unit_id,
            'factor' => 1,
            'barcode' => self::text($row['barcode'] ?? null) ?? $this->codes->nextBarcode(),
            'retail_price' => $row['retail_price'],
            'wholesale_price' => self::blank($row['wholesale_price'] ?? null),
            'school_price' => self::blank($row['school_price'] ?? null),
        ])->save();

        foreach ($packs as $pack) {
            $unit = $current->first(fn (ProductUnit $u) => ! $u->is_base && $u->unit_id === (int) $pack['unit_id'])
                ?? new ProductUnit(['product_id' => $product->id, 'variant_id' => $variant->id, 'is_base' => false]);

            $barcode = $singleVariant ? self::text($pack['barcode'] ?? null) : $unit->barcode;

            $unit->fill([
                'unit_id' => (int) $pack['unit_id'],
                'factor' => $pack['factor'],
                'barcode' => $barcode ?? $this->codes->nextBarcode(),
                'retail_price' => $pack['retail_price'],
                'wholesale_price' => self::blank($pack['wholesale_price'] ?? null),
                'school_price' => self::blank($pack['school_price'] ?? null),
            ])->save();
        }
    }

    /**
     * Variants taken out of the form: deleted if they've never moved stock
     * or been in a class set, otherwise archived to keep their history.
     *
     * @param  Collection<int, ProductVariant>  $variants
     * @return array{deleted?: int, archived?: int}
     */
    private function removeVariants(Collection $variants): array
    {
        $result = [];

        foreach ($variants as $variant) {
            $used = StockMovement::query()->where('variant_id', $variant->id)->exists()
                || ClassSetItem::query()->where('variant_id', $variant->id)->exists();

            if ($used) {
                $variant->update(['is_active' => false]);
                $result['archived'] = ($result['archived'] ?? 0) + 1;
            } else {
                $variant->delete();
                $result['deleted'] = ($result['deleted'] ?? 0) + 1;
            }
        }

        return $result;
    }

    private function checkIsbn($validator, array $data): void
    {
        $isbn = Product::normalizeIsbn($data['isbn'] ?? null);

        if ($isbn !== null && ! ProductCodes::isValidIsbn($isbn)) {
            $validator->errors()->add('isbn', 'This isn’t a valid ISBN. Check the digits (10 or 13, as printed on the book).');
        }
    }

    private function checkVariantsBelongToProduct($validator, array $data, ?Product $product): void
    {
        $ids = $product ? $product->variants()->pluck('id')->all() : [];

        foreach (array_values($data['variants'] ?? []) as $i => $row) {
            if (filled($row['id'] ?? null) && ! in_array((int) $row['id'], $ids, true)) {
                $validator->errors()->add("variants.$i.id", 'This variant doesn’t belong to the item.');
            }
        }
    }

    private function checkOptionCombinations($validator, array $data, int $optionCount): void
    {
        if ($optionCount === 0) {
            return;
        }

        $seen = [];
        foreach (array_values($data['variants'] ?? []) as $i => $row) {
            $key = mb_strtolower(implode('|', array_map(fn ($n) => trim((string) ($row["option$n"] ?? '')), range(1, $optionCount))));

            if (isset($seen[$key])) {
                $validator->errors()->add("variants.$i.option1", 'Two variants have the same options.');
            }
            $seen[$key] = true;
        }
    }

    private function checkBarcodesDistinct($validator, array $data): void
    {
        $seen = [];
        $single = count($data['variants'] ?? []) === 1;
        $fields = collect($data['variants'] ?? [])->values()->map(fn ($row, $i) => ["variants.$i.barcode", $row['barcode'] ?? null]);

        if ($single) {
            $fields = $fields->merge(collect($data['packs'] ?? [])->values()->map(fn ($pack, $i) => ["packs.$i.barcode", $pack['barcode'] ?? null]));
        }

        foreach ($fields as [$field, $barcode]) {
            $barcode = self::text($barcode);
            if ($barcode === null) {
                continue;
            }
            if (isset($seen[mb_strtolower($barcode)])) {
                $validator->errors()->add($field, 'This barcode is used twice in this item.');
            }
            $seen[mb_strtolower($barcode)] = true;
        }
    }

    private function checkPackUnits($validator, array $data): void
    {
        foreach (array_values($data['packs'] ?? []) as $i => $pack) {
            if ((int) ($pack['unit_id'] ?? 0) === (int) ($data['base_unit_id'] ?? 0)) {
                $validator->errors()->add("packs.$i.unit_id", 'A pack can’t be the base unit itself.');
            }
        }
    }

    /** The base unit and stock tracking can't change once they'd change what existing stock means. */
    private function checkStockSensitiveChanges($validator, array $data, ?Product $product): void
    {
        if (! $product) {
            return;
        }

        $variantIds = $product->variants()->pluck('id');

        if ((int) ($data['base_unit_id'] ?? 0) !== $product->base_unit_id
            && StockMovement::query()->whereIn('variant_id', $variantIds)->exists()) {
            $validator->errors()->add('base_unit_id', 'This item already has stock history, so its base unit can’t change.');
        }

        if ($product->track_stock && ! ($data['track_stock'] ?? true)
            && StockLevel::query()->whereIn('variant_id', $variantIds)->where('quantity', '!=', 0)->exists()) {
            $validator->errors()->add('track_stock', 'This item has stock on hand. Adjust it to zero before you stop tracking stock.');
        }
    }

    /** @return list<string> */
    private function optionNames(array $data): array
    {
        if (! ($data['has_options'] ?? false)) {
            return [];
        }

        return array_values(array_filter(
            array_map(fn ($option) => trim((string) ($option['name'] ?? '')), $data['options'] ?? []),
            fn (string $name) => $name !== '',
        ));
    }

    private static function blank(mixed $value): mixed
    {
        return $value === '' || $value === null ? null : $value;
    }

    private static function text(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
