<div>
    <x-page-header title="Customer returns" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Sales' => route('shop.sales.index'), 'Returns' => null]">
        <x-slot:actions>
            @can('pos.access')
                <a href="{{ route('shop.pos') }}" wire:navigate class="btn btn-sm btn-primary"><i class="ri-arrow-go-back-line me-1"></i>Take a return at the till</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if ($filtered)
        <div class="row g-4 mb-1">
            <div class="col-sm-6 col-xl-3"><x-stat-card label="Returned (matching the filters)" :value="money($total)" icon="ri-arrow-go-back-line" color="warning" /></div>
        </div>
    @endif

    <div class="card">
        <div class="card-header hstack flex-wrap gap-3">
            <div class="form-icon flex-grow-1" style="max-width: 20rem">
                <input type="search" class="form-control form-control-icon" placeholder="Return or invoice number, customer" aria-label="Search returns" wire:model.live.debounce.300ms="search">
                <i class="ri-search-2-line text-muted"></i>
            </div>
            <div wire:ignore x-data="datePicker()" style="width: 9.5rem">
                <input type="text" class="form-control" placeholder="From dd/mm/yyyy" aria-label="From date" autocomplete="off" wire:model.live="from">
            </div>
            <div wire:ignore x-data="datePicker()" style="width: 9.5rem">
                <input type="text" class="form-control" placeholder="To dd/mm/yyyy" aria-label="To date" autocomplete="off" wire:model.live="to">
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="fs-13">
                            <th scope="col" class="ps-4">Return</th>
                            <th scope="col">Date</th>
                            <th scope="col">Against</th>
                            <th scope="col">Customer</th>
                            <th scope="col" class="text-end">Value</th>
                            <th scope="col">Settled</th>
                            <th scope="col" class="pe-4">By</th>
                        </tr>
                    </thead>
                    <tbody wire:loading.class="opacity-50">
                        @forelse ($returns as $return)
                            <tr wire:key="return-{{ $return->id }}" @class(['fs-13', 'text-muted' => $return->isVoided()])>
                                <td class="ps-4">
                                    <a href="{{ route('shop.sale-returns.show', $return) }}" wire:navigate class="fw-semibold font-monospace">{{ $return->number }}</a>
                                    @if ($return->isVoided()) <span class="badge bg-danger-subtle text-danger ms-1">Void</span> @endif
                                </td>
                                <td class="text-nowrap">{{ $return->return_date->format('j M Y') }}</td>
                                <td class="font-monospace">{{ $return->sale?->number ?? 'No invoice' }}</td>
                                <td>{{ $return->customer->is_walk_in ? 'Walk-in' : $return->customer->name }}</td>
                                <td @class(['text-end text-nowrap fw-semibold', 'text-decoration-line-through' => $return->isVoided()])>{{ money($return->total) }}</td>
                                <td class="text-nowrap">
                                    @if ($return->exchangeSale) Exchanged on {{ $return->exchangeSale->number }}
                                    @elseif ($return->credited > 0 && $return->refunded > 0) Refund and account
                                    @elseif ($return->credited > 0) Off their account
                                    @else Refunded
                                    @endif
                                </td>
                                <td class="pe-4 text-muted">{{ $return->user?->name ?? 'System' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-6">{{ $filtered ? 'No returns match these filters.' : 'No customer returns yet. They’re taken at the till with Return.' }}</td></tr>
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
