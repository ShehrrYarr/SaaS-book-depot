<div>
    <x-page-header title="Stock adjustments" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Stock levels' => route('shop.stock.index'), 'Adjustments' => null]">
        <x-slot:actions>
            <a href="{{ route('shop.adjustments.create', ['direction' => 'out', 'reason' => 'damaged']) }}" wire:navigate class="btn btn-sm btn-light">
                <i class="ri-delete-bin-6-line me-1"></i>Write off stock
            </a>
            <a href="{{ route('shop.adjustments.create') }}" wire:navigate class="btn btn-sm btn-primary">
                <i class="ri-add-line me-1"></i>New adjustment
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="card-header hstack flex-wrap gap-3">
            <div class="form-icon flex-grow-1" style="max-width: 20rem">
                <input type="search" class="form-control form-control-icon" placeholder="Search number or note" aria-label="Search adjustments" wire:model.live.debounce.300ms="search">
                <i class="ri-search-2-line text-muted"></i>
            </div>
            <div class="btn-group" role="group" aria-label="Kind of adjustment">
                @foreach (['' => 'All', 'in' => 'Added', 'out' => 'Removed', 'write_off' => 'Write-offs'] as $value => $label)
                    <input type="radio" class="btn-check" id="kind-{{ $value ?: 'all' }}" value="{{ $value }}" wire:model.live="kind">
                    <label class="btn btn-sm btn-outline-primary" for="kind-{{ $value ?: 'all' }}">{{ $label }}</label>
                @endforeach
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="ps-4">Number</th>
                            <th scope="col">Date</th>
                            <th scope="col">Type</th>
                            <th scope="col" class="text-end">Items</th>
                            @if ($canSeeCost) <th scope="col" class="text-end">Value at cost</th> @endif
                            <th scope="col" class="pe-4">By</th>
                        </tr>
                    </thead>
                    <tbody wire:loading.class="opacity-50">
                        @forelse ($adjustments as $adjustment)
                            <tr wire:key="adjustment-{{ $adjustment->id }}">
                                <td class="ps-4"><a href="{{ route('shop.adjustments.show', $adjustment) }}" wire:navigate class="fw-semibold font-monospace">{{ $adjustment->number }}</a></td>
                                <td class="text-nowrap fs-13">{{ $adjustment->created_at->format('j M Y, g:i a') }}</td>
                                <td>
                                    <span @class(['badge', 'bg-success-subtle text-success' => $adjustment->isIncrease(), 'bg-danger-subtle text-danger' => $adjustment->reason->isWriteOff(), 'bg-secondary-subtle text-secondary' => ! $adjustment->isIncrease() && ! $adjustment->reason->isWriteOff()])>
                                        {{ $adjustment->title() }}
                                    </span>
                                    <span class="fs-13 ms-1">{{ $adjustment->reason->label() }}</span>
                                    @if ($adjustment->note) <div class="fs-12 text-muted text-truncate" style="max-width: 24rem">{{ $adjustment->note }}</div> @endif
                                </td>
                                <td class="text-end">{{ $adjustment->items_count }}</td>
                                @if ($canSeeCost)
                                    <td class="text-end">{{ $adjustment->isIncrease() ? '' : '-' }}{{ money($adjustment->total_cost) }}</td>
                                @endif
                                <td class="pe-4 text-muted fs-13">{{ $adjustment->user?->name ?? 'System' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-6">No adjustments yet. Use them for opening stock, recounts, and damaged or lost stock.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($adjustments->hasPages())
            <div class="card-footer">{{ $adjustments->links() }}</div>
        @endif
    </div>
</div>
