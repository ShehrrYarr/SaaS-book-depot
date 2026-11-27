<div>
    <x-page-header title="Low stock & reorder" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Reports' => route('shop.reports.index'), 'Low stock & reorder' => null]">
        <x-slot:actions>@include('livewire.shop.reports.partials.actions')</x-slot:actions>
    </x-page-header>
    <p class="d-none d-print-block text-muted">{{ $currentShop->name }} · {{ now()->format('j M Y') }}</p>

    <div class="card">
        <div class="card-header hstack flex-wrap gap-3 d-print-none">
            <div class="form-icon flex-grow-1" style="max-width: 18rem">
                <input type="search" class="form-control form-control-icon" placeholder="Item, SKU or barcode" aria-label="Search" wire:model.live.debounce.300ms="search">
                <i class="ri-search-2-line text-muted"></i>
            </div>
            <select class="form-select w-auto" wire:model.live="show" aria-label="Which items">
                <option value="reorder">Low or out of stock</option>
                <option value="low">Low stock only</option>
                <option value="out">Out of stock only</option>
            </select>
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
                <option value="sold">Fastest selling first</option>
                <option value="stock">Least stock first</option>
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
                            <th scope="col" class="text-end">Alert level</th>
                            <th scope="col" class="text-end">Sold, 30 days</th>
                            <th scope="col" class="text-end">Lasts</th>
                            <th scope="col" class="pe-4">Last bought</th>
                        </tr>
                    </thead>
                    <tbody wire:loading.class="opacity-50">
                        @forelse ($variants as $variant)
                            @php
                                $purchase = $purchases->get($variant->last_bill_item_id);
                                $days = \App\Livewire\Shop\Reports\Reorder::daysLeft($variant->on_hand, $variant->sold_30);
                                $unit = $variant->product->baseUnit?->short_name;
                            @endphp
                            <tr wire:key="variant-{{ $variant->id }}" class="fs-13">
                                <td class="ps-4">
                                    <a href="{{ route('shop.products.show', $variant->product_id) }}" wire:navigate class="fw-semibold">{{ $variant->displayName() }}</a>
                                    <span class="d-block text-muted fs-12">{{ $variant->sku }} · {{ $variant->product->category->fullName() }}</span>
                                </td>
                                <td class="text-end text-nowrap">
                                    @if (! Decimal::isPositive($variant->on_hand))
                                        <span class="badge bg-danger-subtle text-danger">{{ Decimal::isZero($variant->on_hand) ? 'Out' : qty($variant->on_hand) }}</span>
                                    @else
                                        <span class="fw-semibold text-warning">{{ qty($variant->on_hand) }}</span> <span class="text-muted fs-12">{{ $unit }}</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap text-muted">{{ Decimal::isPositive($variant->alert_level) ? qty($variant->alert_level) : 'Off' }}</td>
                                <td class="text-end text-nowrap">{{ Decimal::isPositive($variant->sold_30) ? qty($variant->sold_30) : '' }}</td>
                                <td class="text-end text-nowrap">
                                    @if ($days === null)
                                        <span class="text-muted">—</span>
                                    @else
                                        <span @class(['text-danger fw-semibold' => $days <= 7])>{{ $days }} {{ Str::plural('day', $days) }}</span>
                                    @endif
                                </td>
                                <td class="pe-4">
                                    @if ($purchase)
                                        <span class="d-block">{{ $purchase->bill->supplier->name }}</span>
                                        <span class="text-muted fs-12">
                                            {{ $purchase->bill->bill_date->format('j M Y') }}
                                            @if ($canSeeCost) · {{ money($purchase->landed_cost) }} per {{ $unit ?? 'unit' }} @endif
                                        </span>
                                    @else
                                        <span class="text-muted">Never bought</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-6">{{ $search !== '' || $categoryFilter !== '' ? 'No items match these filters.' : 'Nothing is low or out of stock.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($variants->hasPages())
            <div class="card-footer d-print-none">{{ $variants->links() }}</div>
        @endif
    </div>

    <p class="fs-12 text-muted"><i class="ri-information-line me-1"></i>Active stock-tracked items at or below their alert level (each item’s own, or the shop default from Shop settings), or with nothing left. “Sold, 30 days” is sales less customer returns over the last 30 days, and “Lasts” is how long the stock would last at that rate.</p>
</div>
