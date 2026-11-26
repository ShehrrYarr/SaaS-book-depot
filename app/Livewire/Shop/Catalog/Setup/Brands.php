<?php

namespace App\Livewire\Shop\Catalog\Setup;

use App\Models\Brand;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

/** Publishers and brands. New ones are also created from the product form by typing a new name. */
class Brands extends Component
{
    use WithPagination;

    public string $search = '';

    public string $newName = '';

    public ?int $editingId = null;

    public string $editingName = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function add(): void
    {
        $this->newName = trim(preg_replace('/\s+/u', ' ', $this->newName));
        $this->validate(['newName' => ['required', 'string', 'max:100', Rule::unique('brands', 'name')->where('shop_id', CurrentShop::id())]],
            ['newName.unique' => 'That name is already in the list.'], ['newName' => 'name']);

        Brand::create(['name' => $this->newName]);
        $this->dispatch('toast', message: "Added “{$this->newName}”.");
        $this->newName = '';
    }

    public function startEdit(int $id): void
    {
        $brand = Brand::query()->findOrFail($id);
        $this->editingId = $brand->id;
        $this->editingName = $brand->name;
        $this->resetErrorBag();
    }

    public function cancelEdit(): void
    {
        $this->reset('editingId', 'editingName');
    }

    public function saveEdit(): void
    {
        $brand = Brand::query()->findOrFail($this->editingId);
        $this->editingName = trim(preg_replace('/\s+/u', ' ', $this->editingName));
        $this->validate(['editingName' => ['required', 'string', 'max:100', Rule::unique('brands', 'name')->where('shop_id', CurrentShop::id())->ignore($brand->id)]],
            ['editingName.unique' => 'That name is already in the list.'], ['editingName' => 'name']);

        $brand->update(['name' => $this->editingName]);
        $this->cancelEdit();
    }

    public function delete(int $id): void
    {
        $brand = Brand::query()->withCount('products')->findOrFail($id);

        if ($brand->products_count > 0) {
            $this->dispatch('toast', type: 'error', message: "{$brand->products_count} item(s) use “{$brand->name}”. Change them first.");

            return;
        }

        $brand->delete();
        $this->dispatch('toast', message: "Deleted “{$brand->name}”.");
    }

    public function render(): View
    {
        $like = '%'.addcslashes(trim($this->search), '%_\\').'%';

        return view('livewire.shop.catalog.setup.brands', [
            'brands' => Brand::query()->withCount('products')
                ->when(trim($this->search) !== '', fn ($q) => $q->where('name', 'like', $like))
                ->orderBy('name')->paginate(25),
        ]);
    }
}
