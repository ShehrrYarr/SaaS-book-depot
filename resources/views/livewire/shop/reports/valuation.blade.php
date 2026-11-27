<div>
    <x-page-header title="Stock valuation" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Reports' => route('shop.reports.index'), 'Stock valuation' => null]">
        <x-slot:actions>@include('livewire.shop.reports.partials.actions')</x-slot:actions>
    </x-page-header>
    <p class="d-none d-print-block text-muted">{{ $currentShop->name }} · as of {{ now()->format('j M Y, g:i a') }}</p>

    <div class="row g-4 mb-1">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Value at cost" :value="money($totals->cost_value)" icon="ri-stack-line" color="primary" hint="At weighted-average cost" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Value at retail" :value="money($totals->retail_value)" icon="ri-price-tag-3-line" color="info" hint="At today’s retail prices" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Profit in stock" :value="money($profit)" icon="ri-funds-line" color="success" :hint="$margin === null ? 'If it all sold at retail' : $margin.'% of retail, if it all sold at retail'" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Items in stock" :value="number_format($totals->in_stock)" icon="ri-book-2-line" color="secondary"
                         :hint="qty($totals->units).' units'.($totals->below_zero ? ' · '.$totals->below_zero.' below zero, not counted' : '')" />
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header hstack flex-wrap gap-3 d-print-none">
                    <div class="form-icon flex-grow-1" style="max-width: 18rem">
                        <input type="search" class="form-control form-control-icon" placeholder="Item, SKU or barcode" aria-label="Search" wire:model.live.debounce.300ms="search">
                        <i class="ri-search-2-line text-muted"></i>
                    </div>
                    <select class="form-select w-auto" wire:model.live="categoryFilter" aria-label="Filter by category">
                        <option value="">Every category</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @foreach ($category->children as $child)
                                <option value="{{ $child->id }}">&nbsp;&nbsp;&nbsp;{{ $child->name }}</option>
                            @endforeach
                        @endforeach
                    </select>
                    <select class="form-select w-auto" wire:model.live="sort" aria-label="Sort">
                        <option value="cost">Highest value first</option>
                        <option value="retail">Highest retail value first</option>
                        <option value="stock">Most stock first</option>
                        <option value="name">By name</option>
                    </select>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr class="fs-13">
                                    <th scope="col" class="ps-4">Item</th>
                                    <th scope="col" class="text-end">In stock</th>
                                    <th scope="col" class="text-end">Avg cost</th>
                                    <th scope="col" class="text-end">At cost</th>
                                    <th scope="col" class="text-end pe-4">At retail</th>
                                </tr>
                            </thead>
                            <tbody wire:loading.class="opacity-50">
                                @forelse ($variants as $variant)
                                    <tr wire:key="variant-{{ $variant->id }}" class="fs-13">
                                        <td class="ps-4">
                                            <a href="{{ route('shop.products.show', $variant->product_id) }}" wire:navigate class="fw-semibold">{{ $variant->displayName() }}</a>
                                            @unless ($variant->product->is_active && $variant->is_active) <span class="badge bg-secondary-subtle text-secondary ms-1">Archived</span> @endunless
                                            <span class="d-block text-muted fs-12">{{ $variant->sku }} · {{ $variant->product->category->fullName() }}</span>
                                        </td>
                                        <td @class(['text-end text-nowrap', 'text-danger' => Decimal::isNegative($variant->on_hand)])>{{ qty($variant->on_hand) }} <span class="text-muted fs-12">{{ $variant->product->baseUnit?->short_name }}</span></td>
                                        <td class="text-end text-nowrap text-muted">{{ money($variant->avg_cost) }}</td>
                                        <td class="text-end text-nowrap fw-semibold">{{ money($variant->cost_value) }}</td>
                                        <td class="text-end text-nowrap pe-4">{{ money($variant->retail_value) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted py-6">{{ $search !== '' || $categoryFilter !== '' ? 'No stock matches these filters.' : 'There’s no stock on hand.' }}</td></tr>
                                @endforelse
                            </tbody>
                            @if ($variants->total() > 0)
                                <tfoot class="table-light fw-semibold">
                                    <tr class="fs-13">
                                        <td class="ps-4">Total ({{ number_format($variants->total()) }})</td>
                                        <td class="text-end text-nowrap">{{ qty($totals->units) }}</td>
                                        <td></td>
                                        <td class="text-end text-nowrap">{{ money($totals->cost_value) }}</td>
                                        <td class="text-end text-nowrap pe-4">{{ money($totals->retail_value) }}</td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
                @if ($variants->hasPages())
                    <div class="card-footer d-print-none">{{ $variants->links() }}</div>
                @endif
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">By category</h5></div>
                <div class="card-body p-0">
                    <table class="table align-middle mb-0 fs-13">
                        <thead class="table-light">
                            <tr>
                                <th scope="col" class="ps-4">Category</th>
                                <th scope="col" class="text-end">At cost</th>
                                <th scope="col" class="text-end pe-4">At retail</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($byCategory as $row)
                                <tr wire:key="cat-{{ $row->id }}">
                                    <td class="ps-4">
                                        <button type="button" class="btn btn-link p-0 text-reset fw-semibold text-decoration-none text-start d-print-none" wire:click="$set('categoryFilter', '{{ $row->id }}')">{{ $row->name }}</button>
                                        <span class="d-none d-print-inline fw-semibold">{{ $row->name }}</span>
                                        <span class="d-block text-muted fs-12">{{ number_format($row->items) }} {{ Str::plural('item', $row->items) }}</span>
                                    </td>
                                    <td class="text-end text-nowrap">{{ money($row->cost_value) }}</td>
                                    <td class="text-end text-nowrap pe-4">{{ money($row->retail_value) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-4">No stock.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <p class="fs-12 text-muted"><i class="ri-information-line me-1"></i>Stock as it is now, in base units. Value at cost uses each item’s weighted-average cost; value at retail uses the base unit’s Retail price. Archived items still on the shelf are included; stock below zero is listed but not valued.</p>
</div>
