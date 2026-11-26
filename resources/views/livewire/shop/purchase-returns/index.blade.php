<div>
    <x-page-header title="Purchase returns" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Purchase bills' => route('shop.purchases.index'), 'Returns' => null]">
        <x-slot:actions>
            <a href="{{ route('shop.purchase-returns.create') }}" wire:navigate class="btn btn-sm btn-primary"><i class="ri-arrow-go-back-line me-1"></i>Return to supplier</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="card-header">
            <div class="form-icon" style="max-width: 22rem">
                <input type="search" class="form-control form-control-icon" placeholder="Search number, supplier or note" aria-label="Search returns" wire:model.live.debounce.300ms="search">
                <i class="ri-search-2-line text-muted"></i>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="fs-13">
                            <th scope="col" class="ps-4">Number</th>
                            <th scope="col">Date</th>
                            <th scope="col">Supplier</th>
                            <th scope="col">Against</th>
                            <th scope="col" class="text-end">Items</th>
                            <th scope="col" class="text-end">Total</th>
                            <th scope="col" class="text-end pe-4">Refunded</th>
                        </tr>
                    </thead>
                    <tbody wire:loading.class="opacity-50">
                        @forelse ($returns as $return)
                            <tr wire:key="return-{{ $return->id }}" @class(['fs-13', 'text-muted' => $return->isVoided()])>
                                <td class="ps-4">
                                    <a href="{{ route('shop.purchase-returns.show', $return) }}" wire:navigate class="fw-semibold font-monospace">{{ $return->number }}</a>
                                    @if ($return->isVoided()) <span class="badge bg-danger-subtle text-danger ms-1">Void</span> @endif
                                </td>
                                <td class="text-nowrap">{{ $return->return_date->format('j M Y') }}</td>
                                <td><a href="{{ route('shop.suppliers.show', $return->supplier) }}" wire:navigate class="text-body">{{ $return->supplier->name }}</a></td>
                                <td>@if ($return->bill)<a href="{{ route('shop.purchases.show', $return->bill) }}" wire:navigate>{{ $return->bill->number }}</a>@else <span class="text-muted">—</span> @endif</td>
                                <td class="text-end">{{ $return->items_count }}</td>
                                <td @class(['text-end text-nowrap fw-semibold', 'text-decoration-line-through' => $return->isVoided()])>{{ money($return->total) }}</td>
                                <td class="text-end text-nowrap pe-4">{{ $return->refund_total > 0 ? money($return->refund_total) : 'Off the balance' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-6">{{ $search !== '' ? 'No returns match your search.' : 'No returns yet. Send back damaged or unsold stock from here or from a bill.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($returns->hasPages())
            <div class="card-footer">{{ $returns->links() }}</div>
        @endif
    </div>
</div>
