@php($title = $profit ? 'Sales & profit by item' : 'Sales by item')
<div>
    <x-page-header :title="$title" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Reports' => route('shop.reports.index'), $title => null]">
        <x-slot:actions>@include('livewire.shop.reports.partials.actions')</x-slot:actions>
    </x-page-header>
    <p class="d-none d-print-block text-muted">{{ $currentShop->name }} · {{ $range->label() }} · by {{ $by }}</p>

    <div class="card d-print-none">
        <div class="card-body hstack flex-wrap gap-3 py-3">
            @include('livewire.shop.reports.partials.period')
            <div class="ms-auto btn-group" role="group" aria-label="Group by">
                <button type="button" wire:click="$set('by', 'item')" @class(['btn btn-sm', 'btn-primary' => $by === 'item', 'btn-light' => $by !== 'item'])>By item</button>
                <button type="button" wire:click="$set('by', 'category')" @class(['btn btn-sm', 'btn-primary' => $by === 'category', 'btn-light' => $by !== 'category'])>By category</button>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-1">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Revenue without GST" :value="money($totals['revenue'])" icon="ri-shopping-bag-3-line" color="primary" hint="After discounts and returns" />
        </div>
        @if ($profit)
            <div class="col-sm-6 col-xl-3">
                <x-stat-card label="Cost of goods sold" :value="money($totals['cost'])" icon="ri-price-tag-3-line" color="secondary" hint="At average cost when sold" />
            </div>
            <div class="col-sm-6 col-xl-3">
                <x-stat-card label="Gross profit" :value="money($totals['profit'])" icon="ri-funds-line" :color="Decimal::isNegative($totals['profit']) ? 'danger' : 'success'"
                             :hint="$totals['margin'] === null ? 'No sales in this period' : $totals['margin'].'% margin'" />
            </div>
        @endif
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Units sold" :value="qty(Decimal::sub($totals['sold'], $totals['returned']))" icon="ri-stack-line" color="info"
                         :hint="Decimal::isZero($totals['returned']) ? 'In base units (pieces, sheets…)' : qty($totals['returned']).' returned, already taken off'" />
        </div>
    </div>

    <div class="card">
        <div class="card-header hstack flex-wrap gap-3 d-print-none">
            <div class="form-icon flex-grow-1" style="max-width: 18rem">
                <input type="search" class="form-control form-control-icon" placeholder="{{ $by === 'item' ? 'Item, SKU or category' : 'Category' }}" aria-label="Search" wire:model.live.debounce.300ms="search">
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
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="fs-13">
                            <th scope="col" class="ps-4">
                                <button type="button" class="btn btn-link p-0 text-reset fw-semibold text-decoration-none" wire:click="sortBy('name')">
                                    {{ $by === 'item' ? 'Item' : 'Category' }}
                                    <i @class(['ri-arrow-'.($direction === 'asc' ? 'up' : 'down').'-s-line' => $activeSort === 'name', 'ri-expand-up-down-line text-muted opacity-50 fs-12' => $activeSort !== 'name'])></i>
                                </button>
                            </th>
                            @if ($by === 'category') <th scope="col" class="text-end">Items</th> @endif
                            <x-table.sort-header column="sold" :active="$activeSort" :direction="$direction" align="end">Sold</x-table.sort-header>
                            <th scope="col" class="text-end">Returned</th>
                            <x-table.sort-header column="revenue" :active="$activeSort" :direction="$direction" align="end">Revenue</x-table.sort-header>
                            @if ($profit)
                                <th scope="col" class="text-end">Cost</th>
                                <x-table.sort-header column="profit" :active="$activeSort" :direction="$direction" align="end">Profit</x-table.sort-header>
                                <x-table.sort-header column="margin" :active="$activeSort" :direction="$direction" align="end">Margin</x-table.sort-header>
                            @endif
                            <th class="pe-4"></th>
                        </tr>
                    </thead>
                    <tbody wire:loading.class="opacity-50">
                        @forelse ($rows as $row)
                            <tr wire:key="row-{{ $by }}-{{ $row->id }}" class="fs-13">
                                <td class="ps-4">
                                    @if ($by === 'item')
                                        <a href="{{ route('shop.products.show', $row->id) }}" wire:navigate class="fw-semibold">{{ $row->name }}</a>
                                        <span class="d-block text-muted fs-12">{{ $row->parent ? $row->parent.' › ' : '' }}{{ $row->category }}</span>
                                    @else
                                        <span class="fw-semibold">{{ $row->parent ? $row->parent.' › ' : '' }}{{ $row->name }}</span>
                                    @endif
                                </td>
                                @if ($by === 'category') <td class="text-end">{{ number_format($row->items) }}</td> @endif
                                <td class="text-end text-nowrap">{{ qty($row->sold) }} @if ($by === 'item' && $row->unit)<span class="text-muted fs-12">{{ $row->unit }}</span>@endif</td>
                                <td class="text-end text-nowrap text-warning">{{ Decimal::isZero($row->returned) ? '' : qty($row->returned) }}</td>
                                <td class="text-end text-nowrap fw-semibold">{{ money($row->revenue) }}</td>
                                @if ($profit)
                                    <td class="text-end text-nowrap text-muted">{{ money($row->cost) }}</td>
                                    <td @class(['text-end text-nowrap fw-semibold', 'text-danger' => Decimal::isNegative($row->profit), 'text-success' => Decimal::isPositive($row->profit)])>{{ money($row->profit) }}</td>
                                    <td class="text-end text-nowrap">{{ $row->margin === null ? '—' : $row->margin.'%' }}</td>
                                @endif
                                <td class="pe-4"></td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted py-6">Nothing sold in this period{{ $search !== '' || $categoryFilter !== '' ? ' matches these filters' : '' }}.</td></tr>
                        @endforelse
                    </tbody>
                    @if ($rows->total() > 0)
                        <tfoot class="table-light fw-semibold">
                            <tr class="fs-13">
                                <td class="ps-4">Total</td>
                                @if ($by === 'category') <td></td> @endif
                                <td class="text-end text-nowrap">{{ $by === 'item' ? qty($totals['sold']) : '' }}</td>
                                <td class="text-end text-nowrap">{{ $by === 'item' && ! Decimal::isZero($totals['returned']) ? qty($totals['returned']) : '' }}</td>
                                <td class="text-end text-nowrap">{{ money($totals['revenue']) }}</td>
                                @if ($profit)
                                    <td class="text-end text-nowrap">{{ money($totals['cost']) }}</td>
                                    <td class="text-end text-nowrap">{{ money($totals['profit']) }}</td>
                                    <td class="text-end text-nowrap">{{ $totals['margin'] === null ? '—' : $totals['margin'].'%' }}</td>
                                @endif
                                <td class="pe-4"></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
        @if ($rows->hasPages())
            <div class="card-footer d-print-none">{{ $rows->links() }}</div>
        @endif
    </div>

    <p class="fs-12 text-muted">
        <i class="ri-information-line me-1"></i>Quantities are in each item’s base unit (a dozen sold counts as 12). Revenue is without GST, after line and bill discounts; returns come off on the day they came back.
        @if ($profit) Cost is the item’s weighted-average cost when it was sold; returned goods go back at that cost. @endif
    </p>
</div>
