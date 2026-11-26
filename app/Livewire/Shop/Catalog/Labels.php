<?php

namespace App\Livewire\Shop\Catalog;

use App\Enums\PriceLevel;
use App\Livewire\Concerns\WithItemPicker;
use App\Models\ProductUnit;
use App\Models\ProductVariant;
use App\Services\Catalog\LabelLayouts;
use App\Support\Decimal;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Pick items and copies, then open the printable sheet in a new tab
 * (permission: products.view). The chosen label size is remembered for
 * the browser session.
 */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Print labels')]
class Labels extends Component
{
    use WithItemPicker;

    private const MAX_COPIES = 500;

    /** @var list<array{key: string, unit_id: int, copies: string}> */
    public array $rows = [];

    public string $layout = LabelLayouts::DEFAULT;

    public string $level = 'retail';

    public bool $showPrice = true;

    public bool $showShop = true;

    public bool $showSku = false;

    public function mount(): void
    {
        $this->layout = array_key_exists((string) session('labels.layout'), LabelLayouts::all()) ? session('labels.layout') : LabelLayouts::DEFAULT;

        $query = ProductVariant::query()->with('units')->where('is_active', true);

        if ($variantId = (int) request()->query('variant')) {
            $query->whereKey($variantId)->get()->each(fn ($variant) => $this->itemPicked($variant));
        } elseif ($productId = (int) request()->query('product')) {
            $query->where('product_id', $productId)->orderBy('sort_order')->get()->each(fn ($variant) => $this->itemPicked($variant));
        }
    }

    public function updatedLayout(): void
    {
        if (array_key_exists($this->layout, LabelLayouts::all())) {
            session(['labels.layout' => $this->layout]);
        }
    }

    protected function itemPicked(ProductVariant $variant, ?ProductUnit $unit = null): void
    {
        $unit ??= $variant->units->firstWhere('is_base', true);

        if (! $unit) {
            return;
        }

        foreach ($this->rows as $i => $row) {
            if ($row['unit_id'] === $unit->id) {
                $this->rows[$i]['copies'] = (string) min(self::MAX_COPIES, $this->copies($row) + 1);

                return;
            }
        }

        $this->rows[] = ['key' => Str::random(8), 'unit_id' => $unit->id, 'copies' => '1'];
    }

    public function removeRow(int $index): void
    {
        unset($this->rows[$index]);
        $this->rows = array_values($this->rows);
    }

    public function clearAll(): void
    {
        $this->rows = [];
    }

    /** One label per item in stock (a pack's label: one per full pack). */
    public function copiesFromStock(): void
    {
        $units = ProductUnit::query()->with('variant.stockLevels')->whereKey(array_column($this->rows, 'unit_id'))->get()->keyBy('id');

        foreach ($this->rows as $i => $row) {
            $unit = $units[$row['unit_id']] ?? null;
            if ($unit) {
                $count = (int) floor((float) Decimal::div($unit->variant->onHand(), $unit->factor));
                $this->rows[$i]['copies'] = (string) max(1, min(self::MAX_COPIES, $count));
            }
        }
    }

    private function copies(array $row): int
    {
        return max(1, min(self::MAX_COPIES, (int) $row['copies']));
    }

    public function render(): View
    {
        $units = ProductUnit::query()->with(['variant.product', 'variant.stockLevels', 'unit'])
            ->whereKey(array_column($this->rows, 'unit_id'))->get()->keyBy('id');

        // Drop rows whose item has since been deleted.
        $rows = array_values(array_filter($this->rows, fn ($row) => isset($units[$row['unit_id']])));
        $total = array_sum(array_map(fn ($row) => $this->copies($row), $rows));
        $layout = LabelLayouts::find($this->layout);
        $level = PriceLevel::tryFrom($this->level) ?? PriceLevel::Retail;

        $printUrl = $rows === [] ? null : route('shop.labels.print', [
            'items' => implode(',', array_map(fn ($row) => $row['unit_id'].'x'.$this->copies($row), $rows)),
            'layout' => $this->layout,
            'level' => $level->value,
            'show' => implode(',', array_keys(array_filter(['price' => $this->showPrice, 'shop' => $this->showShop, 'sku' => $this->showSku]))) ?: 'none',
        ]);

        return view('livewire.shop.catalog.labels', [
            'units' => $units,
            'layouts' => LabelLayouts::all(),
            'levels' => PriceLevel::cases(),
            'total' => $total,
            'sheets' => $layout['roll'] ? null : (int) ceil($total / ($layout['cols'] * $layout['rows'])),
            'printUrl' => $printUrl,
        ]);
    }
}
