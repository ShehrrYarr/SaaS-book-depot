<?php

namespace App\Livewire\Concerns;

use App\Models\ProductUnit;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;

/**
 * Search-and-pick for stock items (variants), used by adjustments, class
 * sets and labels. Pair with <x-item-picker>. Every word typed must match
 * the item name, SKU, an option value or the ISBN; pressing Enter on an
 * exact barcode or SKU (what a scanner sends) picks the item at once.
 */
trait WithItemPicker
{
    public string $pickerSearch = '';

    /** Called with the picked variant, and the unit when a pack barcode was scanned. */
    abstract protected function itemPicked(ProductVariant $variant, ?ProductUnit $unit = null): void;

    /** Narrow the pickable items, e.g. to stock-tracked ones. */
    protected function pickerScope(Builder $query): void {}

    #[Computed]
    public function pickerResults(): Collection
    {
        $term = trim($this->pickerSearch);

        if (mb_strlen($term) < 2) {
            return collect();
        }

        $query = $this->pickerBaseQuery();

        foreach (preg_split('/\s+/u', $term, -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $query->where(fn (Builder $q) => $q
                ->where('products.name', 'like', $like)
                ->orWhere('product_variants.sku', 'like', $like)
                ->orWhere('product_variants.option1', 'like', $like)
                ->orWhere('product_variants.option2', 'like', $like)
                ->orWhere('product_variants.option3', 'like', $like)
                ->orWhere('products.isbn', 'like', $like));
        }

        $results = $query->orderBy('products.name')->orderBy('product_variants.sort_order')->limit(12)->get();

        // A full barcode typed in goes to the top.
        if ($unit = $this->unitByBarcode($term)) {
            $results = $results->reject(fn ($v) => $v->id === $unit->variant_id)->prepend($unit->variant);
        }

        return $results;
    }

    public function pick(int $variantId, ?int $unitId = null): void
    {
        $variant = $this->pickerBaseQuery()->where('product_variants.id', $variantId)->first();

        if ($variant) {
            $unit = $unitId ? $variant->units->firstWhere('id', $unitId) : null;
            $this->itemPicked($variant, $unit);
        }

        $this->resetPicker();
    }

    /** Enter in the search box: exact barcode or SKU first (scanners), else a single search result. */
    public function pickFirst(string $term = ''): void
    {
        $term = trim($term !== '' ? $term : $this->pickerSearch);
        $this->pickerSearch = $term;

        if ($term === '') {
            return;
        }

        if ($unit = $this->unitByBarcode($term)) {
            $this->itemPicked($unit->variant, $unit);
            $this->resetPicker();

            return;
        }

        $bySku = $this->pickerBaseQuery()->where('product_variants.sku', $term)->first();
        $results = $bySku ? collect([$bySku]) : $this->pickerResults;

        if ($results->count() === 1) {
            $this->itemPicked($results->first());
            $this->resetPicker();

            return;
        }

        if ($results->isEmpty()) {
            $this->dispatch('toast', message: "No item matches “{$term}”.", type: 'warning');
        }
    }

    public function resetPicker(): void
    {
        $this->pickerSearch = '';
        unset($this->pickerResults);
    }

    private function unitByBarcode(string $term): ?ProductUnit
    {
        if (! preg_match('/^[A-Za-z0-9\-\.]{4,40}$/', $term)) {
            return null;
        }

        $unit = ProductUnit::query()->with('unit')->where('barcode', $term)->first();

        if (! $unit) {
            return null;
        }

        $variant = $this->pickerBaseQuery()->where('product_variants.id', $unit->variant_id)->first();

        return $variant ? $unit->setRelation('variant', $variant) : null;
    }

    private function pickerBaseQuery(): Builder
    {
        $query = ProductVariant::query()
            ->select('product_variants.*')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->where('products.is_active', true)
            ->where('product_variants.is_active', true)
            ->with(['product.baseUnit', 'units.unit', 'stockLevels']);

        $this->pickerScope($query);

        return $query;
    }
}
