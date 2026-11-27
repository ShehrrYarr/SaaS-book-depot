<div>
    <x-page-header title="Sales" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Sales' => null]">
        <x-slot:actions>
            <a href="{{ route('shop.sale-returns.index') }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-arrow-go-back-line me-1"></i>Returns</a>
            @can('pos.access')
                <a href="{{ route('shop.pos') }}" wire:navigate class="btn btn-sm btn-primary"><i class="ri-shopping-cart-2-line me-1"></i>Point of sale</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4 mb-1">
        <div class="col-sm-6 col-xl-3"><x-stat-card :label="$filtered ? 'Sales (matching the filters)' : 'All sales'" :value="money($total)" icon="ri-shopping-bag-3-line" color="primary" :hint="number_format($count).' invoices, voids not counted'" /></div>
        @if ($customerName)
            <div class="col-sm-6 col-xl-3"><x-stat-card label="Customer" :value="$customerName" icon="ri-user-3-line" color="info" /></div>
        @endif
    </div>

    <div class="card">
        <div class="card-header hstack flex-wrap gap-3">
            <div class="form-icon flex-grow-1" style="max-width: 18rem">
                <input type="search" class="form-control form-control-icon" placeholder="Invoice number or customer" aria-label="Search sales" wire:model.live.debounce.300ms="search">
                <i class="ri-search-2-line text-muted"></i>
            </div>
            <select class="form-select w-auto" wire:model.live="status" aria-label="Filter by status">
                <option value="">Every sale</option>
                <option value="credit">With credit</option>
                <option value="returned">With returns</option>
                <option value="void">Void</option>
            </select>
            @if ($all)
                <select class="form-select w-auto" wire:model.live="cashier" aria-label="Filter by cashier">
                    <option value="">Every cashier</option>
                    @foreach ($cashiers as $option)
                        <option value="{{ $option->id }}">{{ $option->name }}</option>
                    @endforeach
                </select>
            @endif
            <div wire:ignore x-data="datePicker()" style="width: 9.5rem">
                <input type="text" class="form-control" placeholder="From dd/mm/yyyy" aria-label="From date" autocomplete="off" data-date-filter wire:model.live="from">
            </div>
            <div wire:ignore x-data="datePicker()" style="width: 9.5rem">
                <input type="text" class="form-control" placeholder="To dd/mm/yyyy" aria-label="To date" autocomplete="off" data-date-filter wire:model.live="to">
            </div>
            @if ($filtered)
                <button type="button" class="btn btn-link btn-sm text-decoration-none" wire:click="clearFilters"
                        x-on:click="$el.closest('.card-header').querySelectorAll('[data-date-filter]').forEach(input => input.value = '')">Clear filters</button>
            @endif
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="fs-13">
                            <th scope="col" class="ps-4">Invoice</th>
                            <th scope="col">Date</th>
                            <th scope="col">Customer</th>
                            <th scope="col" class="text-end">Items</th>
                            <th scope="col" class="text-end">Total</th>
                            <th scope="col" class="text-end">On account</th>
                            <th scope="col" class="pe-4">By</th>
                        </tr>
                    </thead>
                    <tbody wire:loading.class="opacity-50">
                        @forelse ($sales as $sale)
                            <tr wire:key="sale-{{ $sale->id }}" @class(['fs-13', 'text-muted' => $sale->isVoided()])>
                                <td class="ps-4">
                                    <a href="{{ route('shop.sales.show', $sale) }}" wire:navigate class="fw-semibold font-monospace">{{ $sale->number }}</a>
                                    @if ($sale->isVoided()) <span class="badge bg-danger-subtle text-danger ms-1">Void</span> @endif
                                    @if ($sale->returns_count) <span class="badge bg-warning-subtle text-warning ms-1">Returned</span> @endif
                                </td>
                                <td class="text-nowrap">{{ $sale->sale_date->format('j M Y') }} <span class="text-muted">{{ $sale->created_at->format('g:i a') }}</span></td>
                                <td>{{ $sale->customer->is_walk_in ? 'Walk-in' : $sale->customer->name }}</td>
                                <td class="text-end">{{ $sale->items_count }}</td>
                                <td @class(['text-end text-nowrap fw-semibold', 'text-decoration-line-through' => $sale->isVoided()])>{{ money($sale->total) }}</td>
                                <td class="text-end text-nowrap">{{ $sale->credit > 0 ? money($sale->credit) : '' }}</td>
                                <td class="pe-4 text-muted">{{ $sale->user?->name ?? 'System' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-6">{{ $filtered ? 'No sales match these filters.' : 'No sales yet.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($sales->hasPages())
            <div class="card-footer">{{ $sales->links() }}</div>
        @endif
    </div>
</div>
