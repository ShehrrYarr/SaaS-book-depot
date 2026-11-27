<div>
    <x-page-header title="Sales orders" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Sales orders' => null]">
        <x-slot:actions>
            <a href="{{ route('shop.quotations.index') }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-file-text-line me-1"></i>Quotations</a>
            <a href="{{ route('shop.orders.create') }}" wire:navigate class="btn btn-sm btn-primary"><i class="ri-add-line me-1"></i>New order</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="card-header hstack flex-wrap gap-3">
            <div class="form-icon flex-grow-1" style="max-width: 20rem">
                <input type="search" class="form-control form-control-icon" placeholder="Number or customer" aria-label="Search orders" wire:model.live.debounce.300ms="search">
                <i class="ri-search-2-line text-muted"></i>
            </div>
            <select class="form-select w-auto" wire:model.live="status" aria-label="Filter by status">
                <option value="active">Still to deliver</option>
                <option value="">Every order</option>
                @foreach (\App\Enums\OrderStatus::cases() as $option)
                    <option value="{{ $option->value }}">{{ $option->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="fs-13">
                            <th scope="col" class="ps-4">Order</th>
                            <th scope="col">Date</th>
                            <th scope="col">Customer</th>
                            <th scope="col">Deliver by</th>
                            <th scope="col" class="text-end">Total</th>
                            <th scope="col" class="text-end">Advance</th>
                            <th scope="col" class="pe-4">Status</th>
                        </tr>
                    </thead>
                    <tbody wire:loading.class="opacity-50">
                        @forelse ($orders as $order)
                            <tr wire:key="order-{{ $order->id }}" class="fs-13">
                                <td class="ps-4"><a href="{{ route('shop.orders.show', $order) }}" wire:navigate class="fw-semibold font-monospace">{{ $order->number }}</a></td>
                                <td class="text-nowrap">{{ $order->order_date->format('j M Y') }}</td>
                                <td>{{ $order->customer->name }}</td>
                                <td @class(['text-nowrap', 'text-danger' => $order->delivery_date && $order->delivery_date->lt(today()) && ! $order->isClosed()])>{{ $order->delivery_date?->format('j M Y') ?? '—' }}</td>
                                <td class="text-end text-nowrap fw-semibold">{{ money($order->total) }}</td>
                                <td class="text-end text-nowrap">{{ $order->advance_total > 0 ? money($order->advance_total) : '' }}</td>
                                <td class="pe-4"><span class="badge {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-6">No orders here. A school’s order is delivered in parts; each delivery becomes an invoice.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($orders->hasPages())
            <div class="card-footer">{{ $orders->links() }}</div>
        @endif
    </div>
</div>
