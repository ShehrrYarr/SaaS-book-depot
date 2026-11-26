<?php

namespace App\Services\Catalog;

use App\Models\Category;
use App\Models\Grade;
use App\Models\ProductUnit;
use App\Models\ProductVariant;
use App\Models\Unit;
use App\Support\Audit;
use App\Support\Decimal;
use DateInterval;
use DateTimeInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Options as XlsxOptions;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

/**
 * Imports items from an Excel (.xlsx) or CSV file laid out like the
 * template (App\Services\Catalog\ImportTemplate).
 *
 *  - One row per item, or per variant: rows with option values and the same
 *    name, category, subcategory, brand and edition become one item.
 *  - A row whose SKU already exists updates that item's prices instead.
 *  - Missing categories and subcategories are created; units and classes
 *    must already exist.
 *  - Every item is checked with the product form's rules first. Items with
 *    problems are skipped and reported by spreadsheet row number.
 */
final class CatalogImport
{
    public const MAX_ROWS = 2000;

    /** Column key => header used in the template. */
    public const COLUMNS = [
        'name' => 'Item name',
        'category' => 'Category',
        'subcategory' => 'Subcategory',
        'brand' => 'Publisher / brand',
        'class' => 'Class',
        'subject' => 'Subject',
        'edition' => 'Edition',
        'isbn' => 'ISBN',
        'base_unit' => 'Base unit',
        'tax_rate' => 'GST %',
        'option1_name' => 'Option 1 name',
        'option1' => 'Option 1 value',
        'option2_name' => 'Option 2 name',
        'option2' => 'Option 2 value',
        'option3_name' => 'Option 3 name',
        'option3' => 'Option 3 value',
        'sku' => 'SKU',
        'barcode' => 'Barcode',
        'cost_price' => 'Cost price',
        'retail_price' => 'Retail price',
        'wholesale_price' => 'Wholesale price',
        'school_price' => 'School price',
        'low_stock_threshold' => 'Low-stock alert',
        'opening_stock' => 'Opening stock',
        'pack_unit' => 'Pack unit',
        'pack_size' => 'Pack size',
        'pack_barcode' => 'Pack barcode',
        'pack_retail_price' => 'Pack retail price',
        'pack_wholesale_price' => 'Pack wholesale price',
        'pack_school_price' => 'Pack school price',
    ];

    public const REQUIRED = ['name', 'category', 'retail_price'];

    /** Other headings people use for the same thing (letters and digits only). */
    private const ALIASES = [
        'name' => ['item', 'product', 'productname', 'title', 'bookname', 'description'],
        'brand' => ['publisher', 'brand', 'company'],
        'class' => ['grade'],
        'base_unit' => ['unit'],
        'tax_rate' => ['gst', 'tax', 'taxrate', 'gstpercent'],
        'retail_price' => ['price', 'retail', 'saleprice', 'mrp'],
        'cost_price' => ['cost', 'purchaseprice'],
        'low_stock_threshold' => ['lowstock', 'reorderlevel', 'alertlevel'],
        'opening_stock' => ['stock', 'quantity', 'qty'],
    ];

    public function __construct(private readonly SaveProduct $saveProduct) {}

    /**
     * Reads the first sheet. Rows are keyed by column and carry their
     * spreadsheet row number.
     *
     * @return array{rows: list<array{line: int, values: array<string, string>}>, unknown: list<string>, missing: list<string>, tooMany: bool}
     */
    public function read(string $path, string $extension): array
    {
        if (in_array(strtolower($extension), ['csv', 'txt'], true)) {
            $options = new CsvOptions;
            $options->SHOULD_PRESERVE_EMPTY_ROWS = true;
            $options->FIELD_DELIMITER = $this->guessDelimiter($path);
            $reader = new CsvReader($options);
        } else {
            $options = new XlsxOptions;
            $options->SHOULD_PRESERVE_EMPTY_ROWS = true;
            $reader = new XlsxReader($options);
        }

        $map = null;
        $unknown = [];
        $rows = [];
        $tooMany = false;
        $blank = array_fill_keys(array_keys(self::COLUMNS), '');

        $reader->open($path);
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $line => $row) {
                    $cells = array_map(fn ($value) => self::cellText($value), $row->toArray());

                    if (implode('', $cells) === '') {
                        continue;
                    }

                    if ($map === null) {
                        [$map, $unknown] = $this->mapHeaders($cells);

                        continue;
                    }

                    if (count($rows) >= self::MAX_ROWS) {
                        $tooMany = true;
                        break;
                    }

                    $values = $blank;
                    foreach ($map as $index => $key) {
                        $values[$key] = $cells[$index] ?? '';
                    }

                    if (implode('', $values) !== '') {
                        $rows[] = ['line' => (int) $line, 'values' => $values];
                    }
                }

                break; // first sheet only
            }
        } finally {
            $reader->close();
        }

        $missing = array_values(array_diff(self::REQUIRED, $map ?? []));

        return compact('rows', 'unknown', 'missing', 'tooMany');
    }

    /**
     * What importing the rows would do. Nothing is saved: new categories
     * are created inside a transaction that's rolled back, so every item
     * can be checked with the real rules.
     *
     * @param  list<array{line: int, values: array<string, string>}>  $rows
     * @return array{creates: list<array>, updates: list<array>, errors: array<int, array{line: int, name: string, messages: list<string>}>, newCategories: list<string>}
     */
    public function analyse(array $rows, bool $withCost = true): array
    {
        $errors = [];
        $note = function (int $line, string $name, string $message) use (&$errors): void {
            $errors[$line] ??= ['line' => $line, 'name' => $name, 'messages' => []];
            $errors[$line]['messages'][] = $message;
        };

        $lookups = $this->lookups();
        $skus = collect($rows)->pluck('values.sku')->filter()->values();
        $existing = ProductVariant::query()->with(['product', 'units'])->whereIn('sku', $skus)->get()
            ->keyBy(fn (ProductVariant $variant) => mb_strtolower($variant->sku));

        $updates = [];
        $groups = [];

        foreach ($rows as ['line' => $line, 'values' => $values]) {
            $variant = $values['sku'] !== '' ? $existing->get(mb_strtolower($values['sku'])) : null;

            if ($variant) {
                $update = $this->planUpdate($line, $values, $variant, $lookups, $withCost);
                foreach ($update['problems'] as $message) {
                    $note($line, $update['name'], $message);
                }
                if ($update['problems'] === [] && $update['changes'] !== []) {
                    $updates[] = $update;
                }

                continue;
            }

            $hasOptions = $values['option1'] !== '' || $values['option2'] !== '' || $values['option3'] !== '';
            $key = $hasOptions
                ? 'item:'.mb_strtolower(implode('|', [$values['name'], $values['category'], $values['subcategory'], $values['brand'], $values['edition']]))
                : 'row:'.$line;
            $groups[$key][] = ['line' => $line, 'values' => $values];
        }

        $this->checkDuplicateCodes($groups, $note);

        $creates = [];
        $newCategories = [];

        DB::beginTransaction();
        try {
            foreach ($groups as $group) {
                $first = $group[0]['values'];
                $lines = array_column($group, 'line');
                $name = $first['name'];

                if (collect($lines)->contains(fn ($line) => isset($errors[$line]))) {
                    $this->noteRestOfGroup($lines, $name, $errors, $note);

                    continue;
                }

                $problems = [];
                $categoryId = null;

                if ($first['category'] === '') {
                    $problems[] = 'Category is empty.';
                } elseif (mb_strlen($first['category']) > 80 || mb_strlen($first['subcategory']) > 80) {
                    $problems[] = 'Category names can be at most 80 characters.';
                } else {
                    [$categoryId, $label, $isNew] = $this->resolveCategory($first['category'], $first['subcategory'], $lookups);
                    if ($isNew) {
                        $newCategories[$label] = true;
                    }
                }

                $data = $this->productData($group, $lookups, $withCost, $problems);
                $data['category_id'] = $categoryId;

                if ($problems === []) {
                    try {
                        $this->saveProduct->validate($data);
                    } catch (ValidationException $e) {
                        foreach ($e->errors() as $field => $messages) {
                            $line = preg_match('/^variants\.(\d+)\./', $field, $match) ? ($lines[(int) $match[1]] ?? $lines[0]) : $lines[0];
                            foreach ($messages as $message) {
                                $note($line, $name, $message);
                            }
                        }
                        $this->noteRestOfGroup($lines, $name, $errors, $note);

                        continue;
                    }
                } else {
                    foreach ($problems as $message) {
                        $note($lines[0], $name, $message);
                    }
                    $this->noteRestOfGroup($lines, $name, $errors, $note);

                    continue;
                }

                $creates[] = [
                    'lines' => $lines,
                    'name' => $name,
                    'variants' => count($group),
                    'category' => [$first['category'], $first['subcategory']],
                    'data' => $data,
                ];
            }
        } finally {
            DB::rollBack();
        }

        ksort($errors);

        return [
            'creates' => $creates,
            'updates' => $updates,
            'errors' => $errors,
            'newCategories' => array_keys($newCategories),
        ];
    }

    /**
     * Saves what analyse() found to be in order. Each item is its own
     * transaction, so one failure doesn't undo the rest.
     *
     * @return array{created: int, variants: int, updated: int, failed: list<array{line: int, name: string, messages: list<string>}>}
     */
    public function import(array $plan, bool $withCost = true): array
    {
        $lookups = $this->lookups();
        $created = 0;
        $variants = 0;
        $updated = 0;
        $failed = [];

        foreach ($plan['creates'] as $item) {
            try {
                // Categories first, outside the item's transaction, so a failed item can't undo one another item needs.
                $data = $item['data'];
                $data['category_id'] = $this->resolveCategory($item['category'][0], $item['category'][1], $lookups)[0];

                DB::transaction(fn () => $this->saveProduct->handle(null, $data, $withCost));
                $created++;
                $variants += $item['variants'];
            } catch (ValidationException $e) {
                $failed[] = ['line' => $item['lines'][0], 'name' => $item['name'], 'messages' => Arr::flatten($e->errors())];
            } catch (QueryException) {
                $failed[] = ['line' => $item['lines'][0], 'name' => $item['name'], 'messages' => ['Couldn’t be saved: one of its codes was taken in the meantime.']];
            }
        }

        foreach ($plan['updates'] as $update) {
            $this->applyUpdate($update);
            $updated++;
        }

        if ($created + $updated > 0) {
            Audit::record('catalog.imported', "Imported {$created} item(s) and updated the prices of {$updated} from a spreadsheet", null, [
                'created' => $created, 'variants' => $variants, 'updated' => $updated, 'failed' => count($failed),
            ]);
        }

        return compact('created', 'variants', 'updated', 'failed');
    }

    /** @param  list<array{line: int, values: array<string, string>}>  $group */
    private function productData(array $group, array $lookups, bool $withCost, array &$problems): array
    {
        $first = $group[0]['values'];

        if ($first['name'] === '') {
            $problems[] = 'Item name is empty.';
        }

        $baseUnitId = $first['base_unit'] === '' ? $lookups['defaultUnit'] : $this->unitId($first['base_unit'], $lookups);
        if (! $baseUnitId) {
            $problems[] = "Unknown base unit “{$first['base_unit']}”. Use one of: ".implode(', ', $lookups['unitNames']).'.';
        }

        $gradeId = '';
        if ($first['class'] !== '') {
            $gradeId = $this->gradeId($first['class'], $lookups) ?? '';
            if ($gradeId === '') {
                $problems[] = "Unknown class “{$first['class']}”. Use one of: ".implode(', ', $lookups['gradeNames']).'.';
            }
        }

        // Options: as many as the highest numbered option with values.
        $count = 0;
        foreach ([1, 2, 3] as $n) {
            if (collect($group)->contains(fn ($row) => $row['values']["option$n"] !== '')) {
                $count = $n;
            }
        }
        $optionNames = [];
        for ($n = 1; $n <= $count; $n++) {
            $optionNames[] = ['name' => collect($group)->pluck("values.option{$n}_name")->first(fn ($v) => $v !== '') ?? "Option {$n}"];
        }

        $packs = [];
        $packRow = collect($group)->first(fn ($row) => $row['values']['pack_unit'] !== '' || $row['values']['pack_size'] !== '');
        if ($packRow) {
            $pack = $packRow['values'];
            $packUnitId = $pack['pack_unit'] !== '' ? $this->unitId($pack['pack_unit'], $lookups) : null;

            if (! $packUnitId) {
                $problems[] = $pack['pack_unit'] === ''
                    ? 'Pack size is filled in but Pack unit is empty.'
                    : "Unknown pack unit “{$pack['pack_unit']}”. Use one of: ".implode(', ', $lookups['unitNames']).'.';
            } else {
                $packs[] = [
                    'unit_id' => $packUnitId,
                    'factor' => $pack['pack_size'] !== '' ? $pack['pack_size'] : (string) ($lookups['factors'][$packUnitId] ?? ''),
                    'barcode' => count($group) === 1 ? $pack['pack_barcode'] : '',
                    'retail_price' => $pack['pack_retail_price'],
                    'wholesale_price' => $pack['pack_wholesale_price'],
                    'school_price' => $pack['pack_school_price'],
                ];
            }
        }

        return [
            'name' => $first['name'],
            'brand' => $first['brand'],
            'grade_id' => $gradeId,
            'subject' => $first['subject'],
            'edition' => $first['edition'],
            'isbn' => $first['isbn'],
            'description' => '',
            'base_unit_id' => $baseUnitId,
            'tax_rate' => rtrim($first['tax_rate'], '% '),
            'track_stock' => true,
            'is_active' => true,
            'has_options' => $count > 0,
            'options' => $optionNames,
            'variants' => array_map(fn ($row) => [
                'option1' => $count >= 1 ? $row['values']['option1'] : '',
                'option2' => $count >= 2 ? $row['values']['option2'] : '',
                'option3' => $count >= 3 ? $row['values']['option3'] : '',
                'sku' => $row['values']['sku'],
                'barcode' => $row['values']['barcode'],
                'cost_price' => $withCost ? $row['values']['cost_price'] : '',
                'retail_price' => $row['values']['retail_price'],
                'wholesale_price' => $row['values']['wholesale_price'],
                'school_price' => $row['values']['school_price'],
                'low_stock_threshold' => $row['values']['low_stock_threshold'],
                'opening_stock' => $row['values']['opening_stock'],
            ], $group),
            'packs' => $packs,
        ];
    }

    /** A row whose SKU exists: which prices (and cost, alert level) change. */
    private function planUpdate(int $line, array $values, ProductVariant $variant, array $lookups, bool $withCost): array
    {
        $label = $variant->product->name.($variant->label() !== '' ? ' — '.$variant->label() : '');
        $problems = [];
        $changes = [];
        $base = $variant->units->firstWhere('is_base', true);

        $number = function (string $field, string $label) use ($values, &$problems): ?string {
            $value = $values[$field];
            if ($value === '') {
                return null;
            }
            if (! is_numeric($value) || Decimal::isNegative($value)) {
                $problems[] = "{$label} must be a number, 0 or more.";

                return null;
            }

            return $value;
        };

        foreach (['retail_price' => 'Retail price', 'wholesale_price' => 'Wholesale price', 'school_price' => 'School price'] as $field => $fieldLabel) {
            $value = $number($field, $fieldLabel);
            if ($value !== null && ($base->{$field} === null || Decimal::cmp($value, $base->{$field}) !== 0)) {
                $changes[$field] = $value;
            }
        }

        if ($withCost && ($value = $number('cost_price', 'Cost price')) !== null && ($variant->cost_price === null || Decimal::cmp($value, $variant->cost_price) !== 0)) {
            $changes['cost_price'] = $value;
        }

        if (($value = $number('low_stock_threshold', 'Low-stock alert')) !== null && ($variant->low_stock_threshold === null || Decimal::cmp($value, $variant->low_stock_threshold) !== 0)) {
            $changes['low_stock_threshold'] = $value;
        }

        $packUnit = null;
        if ($values['pack_unit'] !== '') {
            $unitId = $this->unitId($values['pack_unit'], $lookups);
            $packUnit = $unitId ? $variant->units->first(fn (ProductUnit $u) => ! $u->is_base && $u->unit_id === $unitId) : null;

            if (! $packUnit) {
                $problems[] = "This item isn’t sold in “{$values['pack_unit']}” packs yet. Add the pack on the item first.";
            } else {
                foreach (['pack_retail_price' => 'retail_price', 'pack_wholesale_price' => 'wholesale_price', 'pack_school_price' => 'school_price'] as $column => $field) {
                    $value = $number($column, self::COLUMNS[$column]);
                    if ($value !== null && ($packUnit->{$field} === null || Decimal::cmp($value, $packUnit->{$field}) !== 0)) {
                        $changes['pack'][$field] = $value;
                    }
                }
            }
        }

        return [
            'line' => $line,
            'name' => $label,
            'sku' => $variant->sku,
            'variant_id' => $variant->id,
            'pack_unit_id' => $packUnit?->id,
            'changes' => $changes,
            'problems' => $problems,
        ];
    }

    private function applyUpdate(array $update): void
    {
        DB::transaction(function () use ($update) {
            $variant = ProductVariant::query()->with('units')->findOrFail($update['variant_id']);
            $changes = $update['changes'];

            $variant->units->firstWhere('is_base', true)
                ?->fill(Arr::only($changes, ['retail_price', 'wholesale_price', 'school_price']))->save();
            $variant->fill(Arr::only($changes, ['cost_price', 'low_stock_threshold']))->save();

            if (isset($changes['pack']) && $update['pack_unit_id']) {
                $variant->units->firstWhere('id', $update['pack_unit_id'])?->fill($changes['pack'])->save();
            }
        });
    }

    /** SKUs and barcodes used more than once in the file. */
    private function checkDuplicateCodes(array $groups, callable $note): void
    {
        $seen = ['sku' => [], 'barcode' => []];

        foreach ($groups as $group) {
            foreach ($group as $index => ['line' => $line, 'values' => $values]) {
                $codes = [['sku', 'SKU', $values['sku']], ['barcode', 'Barcode', $values['barcode']]];
                if (count($group) === 1) {
                    $codes[] = ['barcode', 'Pack barcode', $values['pack_barcode']];
                }

                foreach ($codes as [$kind, $label, $code]) {
                    if ($code === '') {
                        continue;
                    }
                    $key = mb_strtolower($code);
                    if (isset($seen[$kind][$key]) && $seen[$kind][$key] !== $line) {
                        $note($line, $values['name'], "{$label} {$code} is also used on row {$seen[$kind][$key]}.");
                    }
                    $seen[$kind][$key] ??= $line;
                }
            }
        }
    }

    /** When one row of a multi-row item has a problem, the item's other rows are skipped too: say so. */
    private function noteRestOfGroup(array $lines, string $name, array $errors, callable $note): void
    {
        $withProblems = array_values(array_filter($lines, fn ($line) => isset($errors[$line])));
        $first = $withProblems[0] ?? $lines[0];

        foreach ($lines as $line) {
            if (! isset($errors[$line]) && $line !== $first) {
                $note($line, $name, "Skipped: part of the same item as row {$first}, which has a problem.");
            }
        }
    }

    private function lookups(): array
    {
        $units = Unit::query()->ordered()->get();
        $unitIds = [];
        foreach ($units as $unit) {
            foreach ([$unit->name, $unit->short_name, Str::plural($unit->name)] as $alias) {
                $unitIds[self::key($alias)] ??= $unit->id;
            }
        }

        $grades = Grade::query()->ordered()->get();
        $top = [];
        $children = [];
        foreach (Category::query()->get() as $category) {
            if ($category->parent_id === null) {
                $top[mb_strtolower($category->name)] = $category->id;
            } else {
                $children[$category->parent_id][mb_strtolower($category->name)] = $category->id;
            }
        }

        return [
            'units' => $unitIds,
            'unitNames' => $units->pluck('name')->all(),
            'factors' => $units->whereNotNull('default_factor')->mapWithKeys(fn ($u) => [$u->id => Decimal::trim($u->default_factor)])->all(),
            'defaultUnit' => $units->firstWhere('name', 'Piece')?->id ?? $units->first()?->id,
            'grades' => $grades->mapWithKeys(fn ($g) => [self::key($g->name) => $g->id])->all(),
            'gradeNames' => $grades->pluck('name')->all(),
            'top' => $top,
            'children' => $children,
        ];
    }

    private function unitId(string $name, array $lookups): ?int
    {
        return $lookups['units'][self::key($name)] ?? null;
    }

    /** "Class 5", "class5" and "5" all find Class 5. */
    private function gradeId(string $name, array $lookups): ?int
    {
        $key = self::key($name);

        return $lookups['grades'][$key]
            ?? (ctype_digit($key) ? ($lookups['grades']['class'.$key] ?? null) : null)
            ?? (str_starts_with($key, 'grade') ? ($lookups['grades']['class'.substr($key, 5)] ?? null) : null);
    }

    /**
     * Finds or creates the category (and subcategory), remembering new ones.
     *
     * @return array{0: int, 1: string, 2: bool} id, "Category › Subcategory", whether anything was created
     */
    private function resolveCategory(string $name, string $sub, array &$lookups): array
    {
        $created = false;

        $topId = $lookups['top'][mb_strtolower($name)] ?? null;
        if (! $topId) {
            $topId = Category::create(['name' => $name, 'sort_order' => count($lookups['top'])])->id;
            $lookups['top'][mb_strtolower($name)] = $topId;
            $created = true;
        }

        if ($sub === '') {
            return [$topId, $name, $created];
        }

        $subId = $lookups['children'][$topId][mb_strtolower($sub)] ?? null;
        if (! $subId) {
            $subId = Category::create(['name' => $sub, 'parent_id' => $topId, 'sort_order' => count($lookups['children'][$topId] ?? [])])->id;
            $lookups['children'][$topId][mb_strtolower($sub)] = $subId;
            $created = true;
        }

        return [$subId, "{$name} › {$sub}", $created];
    }

    /** @return array{0: array<int, string>, 1: list<string>} column index => key, unrecognised headings */
    private function mapHeaders(array $cells): array
    {
        $lookup = [];
        foreach (self::COLUMNS as $key => $label) {
            $lookup[self::key($label)] = $key;
            $lookup[self::key($key)] ??= $key;
            foreach (self::ALIASES[$key] ?? [] as $alias) {
                $lookup[$alias] ??= $key;
            }
        }

        $map = [];
        $unknown = [];
        foreach ($cells as $index => $heading) {
            if ($heading === '') {
                continue;
            }

            $key = $lookup[self::key($heading)] ?? null;
            if ($key === null || in_array($key, $map, true)) {
                $unknown[] = $heading;

                continue;
            }

            $map[$index] = $key;
        }

        return [$map, $unknown];
    }

    /** Lower-case letters and digits only: "Item name*" → "itemname". */
    private static function key(string $text): string
    {
        return preg_replace('/[^a-z0-9]/', '', mb_strtolower($text));
    }

    private static function cellText(mixed $value): string
    {
        if (is_float($value)) {
            // Long codes typed as numbers (barcodes, ISBNs) must not turn into 9.78969E+12.
            return floor($value) === $value && abs($value) < 1e15
                ? sprintf('%.0f', $value)
                : rtrim(rtrim(sprintf('%.6F', $value), '0'), '.');
        }

        $text = match (true) {
            $value === null, $value instanceof DateInterval => '',
            is_bool($value) => $value ? '1' : '0',
            $value instanceof DateTimeInterface => $value->format('Y-m-d'),
            default => (string) $value,
        };

        if (! mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        }

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }

    /** Excel saves CSV with semicolons in some regions. */
    private function guessDelimiter(string $path): string
    {
        $handle = @fopen($path, 'r');
        $firstLine = $handle ? (string) fgets($handle) : '';
        if ($handle) {
            fclose($handle);
        }

        return substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
    }
}
