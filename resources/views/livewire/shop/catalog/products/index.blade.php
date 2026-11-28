<div>
    <x-page-header title="Products" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Products' => null]">
        <x-slot:actions>
            @can('products.import')
                <a href="{{ route('shop.products.import') }}" wire:navigate class="btn btn-sm btn-light">
                    <i class="ri-file-excel-2-line me-1"></i>Import
                </a>
            @endcan
            @can('products.manage')
                <a href="{{ route('shop.products.create') }}" wire:navigate class="btn btn-sm btn-primary">
                    <i class="ri-add-line me-1"></i>Add item
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="card-header hstack flex-wrap gap-3">
            <div class="form-icon flex-grow-1" style="max-width: 24rem">
                <input type="search" class="form-control form-control-icon" placeholder="Search name, SKU, barcode or ISBN"
                       aria-label="Search products" wire:model.live.debounce.300ms="search">
                <i class="ri-search-2-line text-muted"></i>
            </div>
            <select class="form-select w-auto" wire:model.live="categoryFilter" aria-label="Filter by category">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @foreach ($category->children as $child)
                        <option value="{{ $child->id }}">&nbsp;&nbsp;&nbsp;{{ $child->name }}</option>
                    @endforeach
                @endforeach
            </select>
            <select class="form-select w-auto" wire:model.live="gradeFilter" aria-label="Filter by class">
                <option value="">All classes</option>
                @foreach ($grades as $grade)
                    <option value="{{ $grade->id }}">{{ $grade->name }}</option>
                @endforeach
            </select>
            <select class="form-select w-auto" wire:model.live="statusFilter" aria-label="Filter by status">
                <option value="active">Active</option>
                <option value="archived">Archived</option>
                <option value="all">Active and archived</option>
            </select>
            @if ($filtered)
                <button type="button" class="btn btn-link btn-sm text-decoration-none" wire:click="clearFilters">Clear filters</button>
            @endif
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <x-table.sort-header column="name" :active="$this->activeSort()" :direction="$direction">Item</x-table.sort-header>
                            <th scope="col">Category</th>
                            <x-table.sort-header column="price" :active="$this->activeSort()" :direction="$direction" align="end">Retail price</x-table.sort-header>
                            <x-table.sort-header column="stock" :active="$this->activeSort()" :direction="$direction" align="end">In stock</x-table.sort-header>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody wire:loading.class="opacity-50">
                        @forelse ($products as $product)
                            <tr wire:key="product-{{ $product->id }}">
                                <td>
                                    <div class="hstack gap-3">
                                        <x-product-picture :product="$product" />
                                        <div class="min-w-0">
                                            <a href="{{ route('shop.products.show', $product) }}" wire:navigate class="fw-semibold text-body">{{ $product->name }}</a>
                                            <div class="fs-12 text-muted">
                                                {{ collect([$product->brand?->name, $product->grade?->name, $product->edition ? 'Ed. '.$product->edition : null])->filter()->implode(' · ') ?: '—' }}
                                                @if ($product->variants_count > 1)
                                                    <span class="badge bg-info-subtle text-info ms-1">{{ $product->variants_count }} variants</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="fs-13">{{ $product->category->fullName() }}</td>
                                <td class="text-end text-nowrap">
                                    {{ money($product->min_price) }}@if ($product->max_price !== null && $product->max_price != $product->min_price) – {{ money($product->max_price) }}@endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($product->track_stock)
                                        <span @class(['text-danger fw-semibold' => (float) $product->on_hand <= 0])>{{ qty($product->on_hand ?? 0) }}</span>
                                        <span class="text-muted fs-12">{{ $product->baseUnit->short_name }}</span>
                                    @else
                                        <span class="badge bg-light text-muted">Not tracked</span>
                                    @endif
                                </td>
                                <td>
                                    <span @class(['badge', 'bg-success-subtle text-success' => $product->is_active, 'bg-secondary-subtle text-secondary' => ! $product->is_active])>
                                        {{ $product->is_active ? 'Active' : 'Archived' }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('shop.products.show', $product) }}" wire:navigate class="btn btn-sm btn-light" x-tooltip="'View'">
                                        <i class="ri-eye-line"></i>
                                    </a>
                                    @can('products.manage')
                                        <a href="{{ route('shop.products.edit', $product) }}" wire:navigate class="btn btn-sm btn-light" x-tooltip="'Edit'">
                                            <i class="ri-pencil-line"></i>
                                        </a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-6">
                                    @if ($filtered)
                                        No items match these filters.
                                    @else
                                        No items yet.
                                        @can('products.manage')
                                            <a href="{{ route('shop.products.create') }}" wire:navigate>Add your first item</a>
                                            @can('products.import') or <a href="{{ route('shop.products.import') }}" wire:navigate>import them from Excel</a>@endcan.
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($products->hasPages())
            <div class="card-footer">{{ $products->links() }}</div>
        @endif
    </div>
</div>
