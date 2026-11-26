<?php

namespace App\Livewire\Shop\Catalog;

use App\Models\Category;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Categories and subcategories (permission: products.manage). */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Categories')]
class Categories extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $code = '';

    public string $parentId = '';

    public bool $isActive = true;

    public function create(?int $parentId = null): void
    {
        $this->resetForm();
        $this->parentId = $parentId ? (string) $parentId : '';
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $category = Category::query()->findOrFail($id);

        $this->resetForm();
        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->code = (string) $category->code;
        $this->parentId = (string) $category->parent_id;
        $this->isActive = $category->is_active;
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function save(): void
    {
        $category = $this->editingId ? Category::query()->findOrFail($this->editingId) : null;
        $this->code = Str::upper(trim($this->code));

        $this->validate([
            'name' => ['required', 'string', 'max:80'],
            'code' => ['nullable', 'alpha_num:ascii', 'max:6'],
            'parentId' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('shop_id', CurrentShop::id())->whereNull('parent_id')],
            'isActive' => ['boolean'],
        ], [], ['parentId' => 'parent category', 'code' => 'SKU code']);

        $parentId = $this->parentId !== '' ? (int) $this->parentId : null;

        if ($category && $parentId !== null) {
            if ($parentId === $category->id) {
                throw ValidationException::withMessages(['parentId' => 'A category can’t be inside itself.']);
            }
            if ($category->children()->exists()) {
                throw ValidationException::withMessages(['parentId' => 'This category has subcategories, so it has to stay at the top level.']);
            }
        }

        $duplicate = Category::query()->where('name', trim($this->name))
            ->when($parentId, fn ($q) => $q->where('parent_id', $parentId), fn ($q) => $q->whereNull('parent_id'))
            ->when($category, fn ($q) => $q->whereKeyNot($category->id))
            ->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['name' => 'There’s already a category with this name here.']);
        }

        $values = [
            'name' => trim($this->name),
            'code' => $this->code !== '' ? $this->code : null,
            'parent_id' => $parentId,
            'is_active' => $this->isActive,
        ];

        if ($category) {
            $category->update($values);
        } else {
            $values['sort_order'] = (int) Category::query()
                ->when($parentId, fn ($q) => $q->where('parent_id', $parentId), fn ($q) => $q->whereNull('parent_id'))
                ->max('sort_order') + 1;
            $category = Category::create($values);
        }

        $this->dispatch('toast', message: "Saved “{$category->name}”.");
        $this->closeForm();
    }

    public function delete(int $id): void
    {
        $category = Category::query()->withCount(['children', 'products'])->findOrFail($id);

        if ($category->children_count > 0 || $category->products_count > 0) {
            $this->dispatch('toast', type: 'error', message: $category->children_count > 0
                ? 'Delete or move its subcategories first.'
                : 'Items are filed under this category. Move them to another category first.');

            return;
        }

        $category->delete();
        $this->dispatch('toast', message: "Deleted “{$category->name}”.");
    }

    /** Moves a category one place up or down among its siblings. */
    public function move(int $id, string $direction): void
    {
        $category = Category::query()->findOrFail($id);
        $siblings = Category::query()
            ->when($category->parent_id, fn ($q) => $q->where('parent_id', $category->parent_id), fn ($q) => $q->whereNull('parent_id'))
            ->ordered()->get()->values();

        $index = $siblings->search(fn ($c) => $c->id === $category->id);
        $swap = $siblings->get($direction === 'up' ? $index - 1 : $index + 1);

        if (! $swap) {
            return;
        }

        DB::transaction(function () use ($siblings, $index, $swap) {
            // Renumber so ties never get stuck.
            $order = $siblings->pluck('id')->all();
            $swapIndex = array_search($swap->id, $order, true);
            [$order[$index], $order[$swapIndex]] = [$order[$swapIndex], $order[$index]];
            foreach ($order as $position => $categoryId) {
                Category::query()->whereKey($categoryId)->update(['sort_order' => $position]);
            }
        });
    }

    private function resetForm(): void
    {
        $this->reset('editingId', 'name', 'code', 'parentId');
        $this->isActive = true;
        $this->resetErrorBag();
    }

    public function render(): View
    {
        $categories = Category::query()->topLevel()->ordered()
            ->withCount('products')
            ->with(['children' => fn ($q) => $q->withCount('products')])
            ->get();

        return view('livewire.shop.catalog.categories', [
            'categories' => $categories,
            'editingHasChildren' => $this->editingId && $categories->firstWhere('id', $this->editingId)?->children->isNotEmpty(),
        ]);
    }
}
