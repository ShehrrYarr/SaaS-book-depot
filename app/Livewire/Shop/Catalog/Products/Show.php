<?php

namespace App\Livewire\Shop\Catalog\Products;

use App\Models\Product;
use App\Models\StockMovement;
use App\Services\Catalog\ProductImages;
use App\Support\Audit;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** One item: variants, barcodes, prices, stock and its stock history (permission: products.view). */
#[Layout('layouts::app', ['area' => 'shop'])]
class Show extends Component
{
    use WithPagination;

    public Product $product;

    #[Url(as: 'variant', except: '')]
    public string $variantFilter = '';

    public function updatedVariantFilter(): void
    {
        $this->resetPage();
    }

    public function archive(): void
    {
        $this->authorize('products.manage');
        $this->product->update(['is_active' => false]);
        Audit::record('product.archived', "Archived product {$this->product->name}", $this->product);
        $this->dispatch('toast', message: "{$this->product->name} is archived: it can’t be sold, and its history is kept.");
    }

    public function restore(): void
    {
        $this->authorize('products.manage');
        $this->product->update(['is_active' => true]);
        Audit::record('product.restored', "Restored product {$this->product->name}", $this->product);
        $this->dispatch('toast', message: "{$this->product->name} is active again.");
    }

    public function delete(): void
    {
        $this->authorize('products.manage');

        if ($this->product->isInUse()) {
            $this->dispatch('toast', message: 'This item has stock history or is in a class set, so it can only be archived.', type: 'error');

            return;
        }

        $name = $this->product->name;
        DB::transaction(function () use ($name) {
            Audit::record('product.deleted', "Deleted product {$name}", $this->product);
            ProductImages::forget($this->product);
            $this->product->delete();
        });

        session()->flash('toast', ['message' => "Deleted {$name}."]);
        $this->redirectRoute('shop.products.index', navigate: true);
    }

    public function render(): View
    {
        $this->product->load(['category.parent', 'brand', 'grade', 'baseUnit', 'variants.units.unit', 'variants.stockLevels']);
        $variantIds = $this->product->variants->pluck('id');

        $movements = StockMovement::query()
            ->with(['variant', 'user', 'reference'])
            ->whereIn('variant_id', $variantIds)
            ->when($this->variantFilter !== '' && $variantIds->contains((int) $this->variantFilter),
                fn ($query) => $query->where('variant_id', (int) $this->variantFilter))
            ->latest('id')
            ->paginate(15);

        return view('livewire.shop.catalog.products.show', [
            'movements' => $movements,
            'canSeeCost' => auth('web')->user()->can('products.view-cost'),
            'packs' => $this->product->variants->first()?->units->where('is_base', false) ?? collect(),
        ])->title($this->product->name);
    }
}
