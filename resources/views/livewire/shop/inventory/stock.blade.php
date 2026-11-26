<div>
    <x-page-header title="Stock levels" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Stock levels' => null]">
        <x-slot:actions>
            <a href="{{ route('shop.stock.movements') }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-history-line me-1"></i>Stock history</a>
            @can('stock.adjust')
                <a href="{{ route('shop.adjustments.create') }}" wire:navigate class="btn btn-sm btn-primary"><i class="ri-scales-3-line me-1"></i>Adjust stock</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Items in stock list" :value="number_format((int) $summary->items)" icon="ri-stack-line" color="primary" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <button type="button" class="btn p-0 w-100 text-start border-0" wire:click="$set('stockFilter', 'low')">
                <x-stat-card label="Low stock" :value="number_format((int) $summary->low_count)" icon="ri-error-warning-line" color="warning" hint="At or below their alert level" />
            </button>
        </div>
        <div class="col-sm-6 col-xl-3">
            <button type="button" class="btn p-0 w-100 text-start border-0" wire:click="$set('stockFilter', 'out')">
                <x-stat-card label="Out of stock" :value="number_format((int) $summary->out_count)" icon="ri-close-circle-line" color="danger" hint="Zero or less on hand" />
            </button>
        </div>
        <div class="col-sm-6 col-xl-3">
            @if ($canSeeCost)
                <x-stat-card label="Stock value at cost" :value="money($summary->cost_value ?? 0)" icon="ri-money-rupee-circle-line" color="success"
                             :hint="'At retail: '.money($summary->retail_value ?? 0)" />
            @else
                <x-stat-card label="Stock value at retail" :value="money($summary->retail_value ?? 0)" icon="ri-money-rupee-circle-line" color="success" />
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-header hstack flex-wrap gap-3">
            <div class="form-icon flex-grow-1" style="max-width: 24rem">
                <input type="search" class="form-control form-control-icon" placeholder="Search name, SKU or barcode"
                       aria-label="Search stock" wire:model.live.debounce.300ms="search">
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
            <select class="form-select w-auto" wire:model.live="stockFilter" aria-label="Filter by stock">
                <option value="">All stock</option>
                <option value="reorder">Needs reordering (low or out)</option>
                <option value="low">Low stock</option>
                <option value="out">Out of stock</option>
            </select>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <x-table.sort-header column="name" :active="$this->activeSort()" :direction="$direction">Item</x-table.sort-header>
                            <th scope="col">Category</th>
                            <x-table.sort-header column="stock" :active="$this->activeSort()" :direction="$direction" align="end">On hand</x-table.sort-header>
                            <th scope="col" class="text-end">Alert at</th>
                            @if ($canSeeCost)
                                <th scope="col" class="text-end">Avg. cost</th>
                                <x-table.sort-header column="value" :active="$this->activeSort()" :direction="$direction" align="end">Value</x-table.sort-header>
                            @endif
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody wire:loading.class="opacity-50">
                        @forelse ($variants as $variant)
                            @php
                                $onHand = (float) $variant->on_hand;
                                $alertLevel = (float) $variant->alert_level;
                                $largestPack = $variant->units->where('is_base', false)->sortByDesc('factor')->first();
                                $status = $onHand <= 0 ? 'out' : ($alertLevel > 0 && $onHand <= $alertLevel ? 'low' : 'ok');
                            @endphp
                            <tr wire:key="stock-{{ $variant->id }}">
                                <td>
                                    <a href="{{ route('shop.products.show', $variant->product_id) }}" wire:navigate class="fw-semibold text-body">{{ $variant->product->name }}</a>
                                    @if ($variant->label() !== '') <span class="text-muted">— {{ $variant->label() }}</span> @endif
                                    <div class="fs-12 text-muted font-monospace">{{ $variant->sku }}</div>
                                </td>
                                <td class="fs-13">{{ $variant->product->category->fullName() }}</td>
                                <td class="text-end text-nowrap">
                                    <span class="fw-semibold">{{ qty($variant->on_hand) }}</span>
                                    <span class="text-muted fs-12">{{ $variant->product->baseUnit->short_name }}</span>
                                    @if ($largestPack && $onHand >= (float) $largestPack->factor)
                                        @php($packs = floor($onHand / (float) $largestPack->factor))
                                        @php($rest = $onHand - $packs * (float) $largestPack->factor)
                                        <div class="fs-11 text-muted">= {{ qty($packs) }} {{ $largestPack->unit->short_name }}@if ($rest > 0) + {{ qty($rest) }}@endif</div>
                                    @endif
                                </td>
                                <td class="text-end text-muted">{{ $alertLevel > 0 ? qty($variant->alert_level) : 'Off' }}</td>
                                @if ($canSeeCost)
                                    <td class="text-end">{{ money($variant->avg_cost) }}</td>
                                    <td class="text-end">{{ money(max(0, (float) $variant->stock_value)) }}</td>
                                @endif
                                <td>
                                    @if ($status === 'out')
                                        <span class="badge bg-danger-subtle text-danger">Out of stock</span>
                                    @elseif ($status === 'low')
                                        <span class="badge bg-warning-subtle text-warning">Low</span>
                                    @else
                                        <span class="badge bg-success-subtle text-success">OK</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @can('stock.adjust')
                                        <a href="{{ route('shop.adjustments.create', ['variant' => $variant->id]) }}" wire:navigate class="btn btn-sm btn-light" x-tooltip="'Adjust stock'" aria-label="Adjust stock">
                                            <i class="ri-scales-3-line"></i>
                                        </a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-6">
                                {{ $stockFilter !== '' || $search !== '' || $categoryFilter !== '' ? 'No items match these filters.' : 'No stock-tracked items yet.' }}
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($variants->hasPages())
            <div class="card-footer">{{ $variants->links() }}</div>
        @endif
    </div>
</div>
