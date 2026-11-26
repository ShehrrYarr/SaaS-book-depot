<div>
    <x-page-header title="Purchase bills" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Purchase bills' => null]">
        <x-slot:actions>
            <a href="{{ route('shop.purchase-returns.index') }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-arrow-go-back-line me-1"></i>Returns</a>
            <a href="{{ route('shop.purchases.create', $supplier !== '' ? ['supplier' => $supplier] : []) }}" wire:navigate class="btn btn-sm btn-primary"><i class="ri-add-line me-1"></i>New bill</a>
        </x-slot:actions>
    </x-page-header>

    @if ($filtered)
        <div class="row g-4 mb-1">
            <div class="col-sm-6 col-xl-3"><x-stat-card label="Bought (matching the filters)" :value="money($total)" icon="ri-shopping-bag-3-line" color="primary" /></div>
        </div>
    @endif

    <div class="card">
        <div class="card-header hstack flex-wrap gap-3">
            <div class="form-icon flex-grow-1" style="max-width: 20rem">
                <input type="search" class="form-control form-control-icon" placeholder="Search number, their bill no. or supplier" aria-label="Search bills" wire:model.live.debounce.300ms="search">
                <i class="ri-search-2-line text-muted"></i>
            </div>
            <select class="form-select w-auto" wire:model.live="supplier" aria-label="Filter by supplier">
                <option value="">All suppliers</option>
                @foreach ($suppliers as $option)
                    <option value="{{ $option->id }}">{{ $option->name }}</option>
                @endforeach
            </select>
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
                            <th scope="col" class="ps-4">Number</th>
                            <th scope="col">Date</th>
                            <th scope="col">Supplier</th>
                            <th scope="col" class="text-end">Items</th>
                            <th scope="col" class="text-end">Total</th>
                            <th scope="col" class="text-end">Paid with it</th>
                            <th scope="col" class="pe-4">By</th>
                        </tr>
                    </thead>
                    <tbody wire:loading.class="opacity-50">
                        @forelse ($bills as $bill)
                            <tr wire:key="bill-{{ $bill->id }}" @class(['fs-13', 'text-muted' => $bill->isVoided()])>
                                <td class="ps-4">
                                    <a href="{{ route('shop.purchases.show', $bill) }}" wire:navigate class="fw-semibold font-monospace">{{ $bill->number }}</a>
                                    @if ($bill->isVoided()) <span class="badge bg-danger-subtle text-danger ms-1">Void</span> @endif
                                    @if ($bill->supplier_invoice_no) <div class="text-muted fs-12">Their bill {{ $bill->supplier_invoice_no }}</div> @endif
                                </td>
                                <td class="text-nowrap">{{ $bill->bill_date->format('j M Y') }}</td>
                                <td><a href="{{ route('shop.suppliers.show', $bill->supplier) }}" wire:navigate class="text-body">{{ $bill->supplier->name }}</a></td>
                                <td class="text-end">{{ $bill->items_count }}</td>
                                <td @class(['text-end text-nowrap fw-semibold', 'text-decoration-line-through' => $bill->isVoided()])>{{ money($bill->total) }}</td>
                                <td class="text-end text-nowrap">{{ $bill->paid_total > 0 ? money($bill->paid_total) : 'On credit' }}</td>
                                <td class="pe-4 text-muted">{{ $bill->user?->name ?? 'System' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-6">{{ $filtered ? 'No bills match these filters.' : 'No purchase bills yet. Enter a supplier’s bill to add its stock and what you owe.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($bills->hasPages())
            <div class="card-footer">{{ $bills->links() }}</div>
        @endif
    </div>
</div>
