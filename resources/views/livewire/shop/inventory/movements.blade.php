<div>
    <x-page-header title="Stock history" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Stock levels' => route('shop.stock.index'), 'Stock history' => null]" />

    <div class="card">
        <div class="card-header hstack flex-wrap gap-3" x-data>
            <div class="form-icon flex-grow-1" style="max-width: 20rem">
                <input type="search" class="form-control form-control-icon" placeholder="Search item or SKU" aria-label="Search movements" wire:model.live.debounce.300ms="search">
                <i class="ri-search-2-line text-muted"></i>
            </div>
            <select class="form-select w-auto" wire:model.live="type" aria-label="Filter by type">
                <option value="">All movements</option>
                @foreach ($types as $movementType)
                    <option value="{{ $movementType->value }}">{{ $movementType->label() }}</option>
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
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="fs-13">
                            <th scope="col" class="ps-4">Date</th>
                            <th scope="col">Item</th>
                            <th scope="col">What</th>
                            <th scope="col" class="text-end">In / out</th>
                            <th scope="col" class="text-end">Balance</th>
                            @if ($canSeeCost) <th scope="col" class="text-end">Value</th> @endif
                            <th scope="col" class="pe-4">By</th>
                        </tr>
                    </thead>
                    <tbody wire:loading.class="opacity-50">
                        @forelse ($movements as $movement)
                            <tr wire:key="movement-{{ $movement->id }}" class="fs-13">
                                <td class="ps-4 text-nowrap">{{ $movement->created_at->format('j M Y, g:i a') }}</td>
                                <td>
                                    <a href="{{ route('shop.products.show', $movement->variant->product_id) }}" wire:navigate class="text-body fw-semibold">{{ $movement->variant->product->name }}</a>
                                    @if ($movement->variant->label() !== '') <span class="text-muted">— {{ $movement->variant->label() }}</span> @endif
                                </td>
                                <td>
                                    <span class="badge {{ $movement->type->badgeClass() }}">{{ $movement->type->label() }}</span>
                                    @if ($movement->reference instanceof \App\Models\StockAdjustment)
                                        @can('stock.adjust')
                                            <a href="{{ route('shop.adjustments.show', $movement->reference) }}" wire:navigate class="ms-1">{{ $movement->reference->number }}</a>
                                        @else
                                            <span class="ms-1">{{ $movement->reference->number }}</span>
                                        @endcan
                                    @endif
                                    @if ($movement->note) <div class="text-muted fs-12">{{ $movement->note }}</div> @endif
                                </td>
                                <td @class(['text-end text-nowrap fw-semibold', 'text-success' => $movement->isIncoming(), 'text-danger' => ! $movement->isIncoming()])>
                                    {{ $movement->isIncoming() ? '+' : '' }}{{ qty($movement->quantity) }} <span class="fw-normal text-muted fs-12">{{ $movement->variant->product->baseUnit->short_name }}</span>
                                    @if ($movement->enteredAs()) <div class="fs-11 text-muted fw-normal">{{ $movement->enteredAs() }}</div> @endif
                                </td>
                                <td class="text-end">{{ qty($movement->balance_after) }}</td>
                                @if ($canSeeCost) <td class="text-end">{{ money($movement->costValue()) }}</td> @endif
                                <td class="pe-4 text-muted">{{ $movement->user?->name ?? 'System' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-6">{{ $filtered ? 'No movements match these filters.' : 'No stock movements yet.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($movements->hasPages())
            <div class="card-footer">{{ $movements->links() }}</div>
        @endif
    </div>
</div>
