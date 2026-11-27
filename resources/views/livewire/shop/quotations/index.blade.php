<div>
    <x-page-header title="Quotations" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Quotations' => null]">
        <x-slot:actions>
            <a href="{{ route('shop.orders.index') }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-file-list-2-line me-1"></i>Sales orders</a>
            <a href="{{ route('shop.quotations.create') }}" wire:navigate class="btn btn-sm btn-primary"><i class="ri-add-line me-1"></i>New quotation</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="card-header hstack flex-wrap gap-3">
            <div class="form-icon flex-grow-1" style="max-width: 20rem">
                <input type="search" class="form-control form-control-icon" placeholder="Number or customer" aria-label="Search quotations" wire:model.live.debounce.300ms="search">
                <i class="ri-search-2-line text-muted"></i>
            </div>
            <select class="form-select w-auto" wire:model.live="status" aria-label="Filter by status">
                <option value="">Any status</option>
                @foreach (\App\Enums\QuotationStatus::cases() as $option)
                    <option value="{{ $option->value }}">{{ $option->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="fs-13">
                            <th scope="col" class="ps-4">Quotation</th>
                            <th scope="col">Date</th>
                            <th scope="col">For</th>
                            <th scope="col">Valid until</th>
                            <th scope="col" class="text-end">Total</th>
                            <th scope="col" class="pe-4">Status</th>
                        </tr>
                    </thead>
                    <tbody wire:loading.class="opacity-50">
                        @forelse ($quotations as $quotation)
                            <tr wire:key="quotation-{{ $quotation->id }}" class="fs-13">
                                <td class="ps-4"><a href="{{ route('shop.quotations.show', $quotation) }}" wire:navigate class="fw-semibold font-monospace">{{ $quotation->number }}</a></td>
                                <td class="text-nowrap">{{ $quotation->quote_date->format('j M Y') }}</td>
                                <td>{{ $quotation->customer->name }}</td>
                                <td class="text-nowrap">{{ $quotation->valid_until?->format('j M Y') ?? '—' }}</td>
                                <td class="text-end text-nowrap fw-semibold">{{ money($quotation->total) }}</td>
                                <td class="pe-4">
                                    @if ($quotation->isExpired())
                                        <span class="badge bg-secondary-subtle text-secondary">Expired</span>
                                    @else
                                        <span class="badge {{ $quotation->status->badgeClass() }}">{{ $quotation->status->label() }}</span>
                                    @endif
                                    @if ($quotation->salesOrder) <span class="text-muted fs-12">→ {{ $quotation->salesOrder->number }}</span> @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-6">No quotations yet. Make one for a school’s booklist, then turn it into an order when they agree.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($quotations->hasPages())
            <div class="card-footer">{{ $quotations->links() }}</div>
        @endif
    </div>
</div>
