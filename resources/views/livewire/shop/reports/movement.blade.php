@php
    // Signed quantities: shown without a sign, with a colour for direction; blank when nothing moved.
    $in = fn ($value) => Decimal::isZero($value) ? '' : qty($value);
    $out = fn ($value) => Decimal::isZero($value) ? '' : qty(Decimal::negate($value));
    $signed = fn ($value) => Decimal::isZero($value) ? '' : (Decimal::isPositive($value) ? '+' : '').qty($value);
@endphp
<div>
    <x-page-header title="Stock movement by item" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Reports' => route('shop.reports.index'), 'Stock movement' => null]">
        <x-slot:actions>@include('livewire.shop.reports.partials.actions')</x-slot:actions>
    </x-page-header>
    <p class="d-none d-print-block text-muted">{{ $currentShop->name }} · {{ $range->label() }}</p>

    <div class="card d-print-none">
        <div class="card-body hstack flex-wrap gap-3 py-3">
            @include('livewire.shop.reports.partials.period')
        </div>
    </div>

    <div class="row g-4 mb-1">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Purchased" :value="qty($totals->purchased)" icon="ri-truck-line" color="success" :hint="Decimal::isZero($totals->supplier_returns) ? 'Units received on bills' : qty(Decimal::negate($totals->supplier_returns)).' returned to suppliers'" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Sold" :value="qty(Decimal::negate($totals->sold))" icon="ri-shopping-bag-3-line" color="primary" :hint="Decimal::isZero($totals->customer_returns) ? 'Units sold' : qty($totals->customer_returns).' returned by customers'" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Adjusted & written off" :value="$signed(Decimal::add(Decimal::add($totals->adjusted, $totals->opening_entered), $totals->written_off)) ?: '0'" icon="ri-scales-3-line" color="warning" hint="Corrections and losses" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Stock at the end" :value="qty($totals->closing)" icon="ri-stack-line" color="info" :hint="'From '.qty($totals->opening).' at the start'" />
        </div>
    </div>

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
                <option value="name">By name</option>
                <option value="sold">Most sold first</option>
                <option value="purchased">Most purchased first</option>
                <option value="closing">Most stock first</option>
            </select>
            <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" role="switch" id="movement-all" wire:model.live="all">
                <label class="form-check-label fs-13" for="movement-all">Include items with no stock or movement</label>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="fs-13">
                            <th scope="col" class="ps-4">Item</th>
                            <th scope="col" class="text-end">Opening</th>
                            <th scope="col" class="text-end">Purchased</th>
                            <th scope="col" class="text-end">Customer returns</th>
                            <th scope="col" class="text-end">Sold</th>
                            <th scope="col" class="text-end">To suppliers</th>
                            <th scope="col" class="text-end">Adjusted</th>
                            <th scope="col" class="text-end">Written off</th>
                            <th scope="col" class="text-end pe-4">Closing</th>
                        </tr>
                    </thead>
                    <tbody wire:loading.class="opacity-50">
                        @forelse ($variants as $variant)
                            <tr wire:key="variant-{{ $variant->id }}" class="fs-13">
                                <td class="ps-4">
                                    <a href="{{ route('shop.stock.movements', ['q' => $variant->sku, 'from' => $range->from->format('d/m/Y'), 'to' => $range->to->format('d/m/Y')]) }}" wire:navigate class="fw-semibold">{{ $variant->displayName() }}</a>
                                    <span class="d-block text-muted fs-12">{{ $variant->sku }} · {{ $variant->product->baseUnit?->short_name }}</span>
                                </td>
                                <td class="text-end text-nowrap text-muted">{{ qty($variant->opening) }}</td>
                                <td class="text-end text-nowrap text-success">{{ $in($variant->purchased) }}</td>
                                <td class="text-end text-nowrap text-success">{{ $in($variant->customer_returns) }}</td>
                                <td class="text-end text-nowrap text-primary">{{ $out($variant->sold) }}</td>
                                <td class="text-end text-nowrap text-primary">{{ $out($variant->supplier_returns) }}</td>
                                <td class="text-end text-nowrap">{{ $signed(Decimal::add($variant->adjusted, $variant->opening_entered)) }}</td>
                                <td class="text-end text-nowrap text-danger">{{ $out($variant->written_off) }}</td>
                                <td @class(['text-end text-nowrap fw-semibold pe-4', 'text-danger' => Decimal::isNegative($variant->closing)])>{{ qty($variant->closing) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted py-6">{{ $search !== '' || $categoryFilter !== '' ? 'No items match these filters.' : 'No stock moved in this period.' }}</td></tr>
                        @endforelse
                    </tbody>
                    @if ($variants->total() > 0)
                        <tfoot class="table-light fw-semibold">
                            <tr class="fs-13">
                                <td class="ps-4">Total ({{ number_format($variants->total()) }})</td>
                                <td class="text-end text-nowrap">{{ qty($totals->opening) }}</td>
                                <td class="text-end text-nowrap">{{ $in($totals->purchased) }}</td>
                                <td class="text-end text-nowrap">{{ $in($totals->customer_returns) }}</td>
                                <td class="text-end text-nowrap">{{ $out($totals->sold) }}</td>
                                <td class="text-end text-nowrap">{{ $out($totals->supplier_returns) }}</td>
                                <td class="text-end text-nowrap">{{ $signed(Decimal::add($totals->adjusted, $totals->opening_entered)) }}</td>
                                <td class="text-end text-nowrap">{{ $out($totals->written_off) }}</td>
                                <td class="text-end text-nowrap pe-4">{{ qty($totals->closing) }}</td>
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

    <p class="fs-12 text-muted"><i class="ri-information-line me-1"></i>Quantities are in each item’s base unit. Opening is the stock just before the first day; closing = opening + purchased + customer returns − sold − returned to suppliers ± adjusted − written off. “Adjusted” includes opening stock entered during the period. Click an item for its stock history.</p>
</div>
