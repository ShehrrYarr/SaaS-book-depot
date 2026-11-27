<div>
    <x-page-header :title="$order->number" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Sales orders' => route('shop.orders.index'), $order->number => null]">
        <x-slot:actions>
            <a href="{{ route('shop.orders.print', $order) }}" target="_blank" class="btn btn-sm btn-light"><i class="ri-printer-line me-1"></i>Print</a>
            @unless ($order->isClosed())
                <button type="button" class="btn btn-sm btn-light text-danger" wire:click="confirmCancel"><i class="ri-close-circle-line me-1"></i>Cancel the rest</button>
                <a href="{{ route('shop.orders.edit', $order) }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-edit-line me-1"></i>Edit</a>
                @can('payments.receive')
                    <a href="{{ route('shop.payments.create', ['kind' => 'customer', 'customer' => $order->customer_id, 'order' => $order->id]) }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-hand-coin-line me-1"></i>Receive advance</a>
                @endcan
                @if ($canDeliver)
                    <a href="{{ route('shop.orders.deliver', $order) }}" wire:navigate class="btn btn-sm btn-primary"><i class="ri-truck-line me-1"></i>Deliver</a>
                @endif
            @endunless
        </x-slot:actions>
    </x-page-header>

    @if ($order->status === \App\Enums\OrderStatus::Cancelled)
        <div class="alert alert-secondary fs-13">
            Cancelled {{ $order->cancelled_at?->format('j M Y') }} by {{ $order->cancelledBy?->name ?? 'System' }}: {{ $order->cancel_reason }}.
            What was delivered before stays invoiced.
        </div>
    @endif

    <div class="row g-4 mb-1">
        <div class="col-sm-6 col-xl-3"><x-stat-card label="Order total" :value="money($order->total)" icon="ri-file-list-2-line" color="primary" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card label="Delivered (invoiced)" :value="money($deliveredTotal)" icon="ri-truck-line" color="success" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card label="Advances received" :value="money($advanceTotal)" icon="ri-hand-coin-line" color="info" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card label="{{ $order->customer->name }}’s balance" :value="money($order->customer->balance)" icon="ri-wallet-3-line" color="warning"
                                                    :hint="\App\Support\Decimal::isNegative($order->customer->balance) ? 'In advance' : 'What they owe now'" /></div>
    </div>

    <div class="row g-4">
        <div class="col-xxl-8">
            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr class="fs-13">
                                    <th scope="col" class="ps-4">Item</th>
                                    <th scope="col" class="text-end">Ordered</th>
                                    <th scope="col" class="text-end">Delivered</th>
                                    <th scope="col" class="text-end">Left</th>
                                    <th scope="col" class="text-end">Price</th>
                                    <th scope="col" class="text-end pe-4">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($order->items as $item)
                                    @php($left = $item->remainingQuantity())
                                    <tr class="fs-13" wire:key="item-{{ $item->id }}">
                                        <td class="ps-4">
                                            <span class="fw-semibold">{{ $item->item_name }}</span>
                                            @if ($item->variant->product->track_stock)
                                                <div class="fs-12 text-muted">{{ qty($item->variant->onHand()) }} {{ $item->variant->product->baseUnit->short_name }} in stock</div>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">{{ qty($item->quantity) }} {{ $item->unit_label }}</td>
                                        <td class="text-end text-nowrap">{{ qty($item->delivered_quantity) }}</td>
                                        <td @class(['text-end text-nowrap', 'fw-semibold text-primary' => \App\Support\Decimal::isPositive($left) && ! $order->isClosed()])>{{ qty($left) }}</td>
                                        <td class="text-end text-nowrap">
                                            {{ money($item->unit_price) }}
                                            @if (\App\Support\Decimal::isPositive($item->discount_percent)) <div class="fs-12 text-muted">less {{ qty($item->discount_percent) }}%</div> @endif
                                        </td>
                                        <td class="text-end text-nowrap fw-semibold pe-4">{{ money($item->line_total) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="fs-13">
                                @if (\App\Support\Decimal::isPositive($order->tax))
                                    <tr><td colspan="5" class="text-end text-muted">GST{{ $order->tax_inclusive ? ' (included)' : '' }}</td><td class="text-end pe-4">{{ money($order->tax) }}</td></tr>
                                @endif
                                <tr class="fw-semibold"><td colspan="5" class="text-end">Total</td><td class="text-end fs-5 pe-4">{{ money($order->total) }}</td></tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xxl-4">
            <div class="card">
                <div class="card-body">
                    <dl class="row mb-0 fs-13">
                        <dt class="col-5 text-muted fw-normal">Customer</dt>
                        <dd class="col-7">
                            @can('customers.view')
                                <a href="{{ route('shop.customers.show', $order->customer) }}" wire:navigate>{{ $order->customer->name }}</a>
                            @else
                                {{ $order->customer->name }}
                            @endcan
                        </dd>
                        <dt class="col-5 text-muted fw-normal">Ordered</dt><dd class="col-7">{{ $order->order_date->format('j M Y') }}</dd>
                        <dt class="col-5 text-muted fw-normal">Deliver by</dt><dd class="col-7">{{ $order->delivery_date?->format('j M Y') ?? '—' }}</dd>
                        <dt class="col-5 text-muted fw-normal">Status</dt><dd class="col-7"><span class="badge {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span></dd>
                        @if ($order->quotation)
                            <dt class="col-5 text-muted fw-normal">From</dt><dd class="col-7"><a href="{{ route('shop.quotations.show', $order->quotation) }}" wire:navigate>{{ $order->quotation->number }}</a></dd>
                        @endif
                        <dt class="col-5 text-muted fw-normal">Made by</dt><dd class="col-7">{{ $order->user?->name ?? 'System' }}</dd>
                        @if ($order->note) <dt class="col-12 text-muted fw-normal mt-2">Note</dt><dd class="col-12 mb-0">{!! nl2br(e($order->note)) !!}</dd> @endif
                    </dl>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h6 class="card-title mb-0">Deliveries</h6></div>
                <ul class="list-group list-group-flush">
                    @forelse ($order->sales as $sale)
                        <li class="list-group-item hstack gap-2 fs-13" wire:key="sale-{{ $sale->id }}">
                            <div class="flex-grow-1">
                                <a href="{{ route('shop.sales.show', $sale) }}" wire:navigate class="fw-semibold">{{ $sale->number }}</a>
                                @if ($sale->isVoided()) <span class="badge bg-danger-subtle text-danger ms-1">Void</span> @endif
                                <div class="text-muted fs-12">{{ $sale->sale_date->format('j M Y') }} · {{ $sale->user?->name }}</div>
                            </div>
                            <span @class(['text-nowrap', 'text-decoration-line-through text-muted' => $sale->isVoided()])>{{ money($sale->total) }}</span>
                        </li>
                    @empty
                        <li class="list-group-item text-muted fs-13">Nothing delivered yet.</li>
                    @endforelse
                </ul>
            </div>

            @if ($order->payments->isNotEmpty())
                <div class="card">
                    <div class="card-header"><h6 class="card-title mb-0">Advances</h6></div>
                    <ul class="list-group list-group-flush">
                        @foreach ($order->payments as $payment)
                            <li class="list-group-item hstack gap-2 fs-13" wire:key="payment-{{ $payment->id }}">
                                <div class="flex-grow-1">
                                    <a href="{{ route('shop.payments.show', $payment) }}" wire:navigate class="fw-semibold">{{ $payment->number }}</a>
                                    @if ($payment->isVoided()) <span class="badge bg-danger-subtle text-danger ms-1">Void</span> @endif
                                    <div class="text-muted fs-12">{{ $payment->payment_date->format('j M Y') }}</div>
                                </div>
                                <span @class(['text-nowrap', 'text-decoration-line-through text-muted' => $payment->isVoided()])>{{ money($payment->amount) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <p class="text-muted fs-12">Advances go on {{ $order->customer->name }}’s account; each delivery is an invoice charged to it, so the balance shows what’s still owed.</p>
        </div>
    </div>

    @if ($showCancel)
        <x-modal :title="'Cancel the rest of '.$order->number.'?'" close="closeCancel">
            <form wire:submit="cancel" novalidate>
                <div class="modal-body vstack gap-3">
                    <p class="mb-0">Nothing more will be delivered. Deliveries already made stay invoiced, and advances stay on the customer’s account (refund them from Payments if needed).</p>
                    <div>
                        <label class="form-label" for="f-cancelReason">Reason<span class="text-danger ms-1">*</span></label>
                        <input type="text" id="f-cancelReason" wire:model="cancelReason" maxlength="255" @class(['form-control', 'is-invalid' => $errors->has('cancelReason')])>
                        @error('cancelReason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" wire:click="closeCancel">Keep it</button>
                    <button type="submit" class="btn btn-danger">Cancel the rest</button>
                </div>
            </form>
        </x-modal>
    @endif
</div>
