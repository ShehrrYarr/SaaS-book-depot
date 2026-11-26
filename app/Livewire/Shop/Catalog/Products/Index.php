<?php

namespace App\Livewire\Shop\Catalog\Products;

use App\Livewire\Concerns\WithTable;
use App\Models\Category;
use App\Models\Grade;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** The shop's items (permission: products.view). */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Products')]
class Index extends Component
{
    use WithTable;

    #[Url(as: 'category', except: '')]
    public string $categoryFilter = '';

    #[Url(as: 'class', except: '')]
    public string $gradeFilter = '';

    #[Url(as: 'status', except: 'active')]
    public string $statusFilter = 'active';

    protected function sortableColumns(): array
    {
        return ['name' => 'products.name', 'price' => 'min_price', 'stock' => 'on_hand', 'updated' => 'products.updated_at'];
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['categoryFilter', 'gradeFilter', 'statusFilter'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'categoryFilter', 'gradeFilter');
        $this->statusFilter = 'active';
        $this->resetPage();
    }

    public function render(): View
    {
        $categories = Category::tree();

        $products = Product::query()
            ->with(['category.parent', 'brand', 'grade', 'baseUnit'])
            ->withCount('variants')
            ->withMin(['units as min_price' => fn ($q) => $q->where('is_base', true)], 'retail_price')
            ->withMax(['units as max_price' => fn ($q) => $q->where('is_base', true)], 'retail_price')
            ->withSum('stockLevels as on_hand', 'quantity')
            ->search($this->search)
            ->when($this->categoryFilter !== '', function ($query) use ($categories) {
                $id = (int) $this->categoryFilter;
                $ids = $categories->firstWhere('id', $id)?->children->pluck('id')->push($id) ?? collect([$id]);
                $query->whereIn('category_id', $ids);
            })
            ->when($this->gradeFilter !== '', fn ($query) => $query->where('grade_id', (int) $this->gradeFilter))
            ->when($this->statusFilter !== 'all', fn ($query) => $query->where('products.is_active', $this->statusFilter !== 'archived'));

        return view('livewire.shop.catalog.products.index', [
            'products' => $this->applySorting($products)->paginate(20),
            'categories' => $categories,
            'grades' => Grade::query()->ordered()->get(),
            'filtered' => $this->search !== '' || $this->categoryFilter !== '' || $this->gradeFilter !== '' || $this->statusFilter !== 'active',
        ]);
    }
}
