<div>
    <x-page-header :title="$sale->number" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Sales' => route('shop.sales.index'), $sale->number => null]">
        <x-slot:actions>
            <a href="{{ route('shop.sales.receipt', $sale) }}" target="_blank" class="btn btn-sm btn-light"><i class="ri-printer-line me-1"></i>Receipt</a>
            <a href="{{ route('shop.sales.invoice', $sale) }}" target="_blank" class="btn btn-sm btn-light"><i class="ri-file-text-line me-1"></i>A4 invoice</a>
            <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn btn-sm btn-success"><i class="ri-whatsapp-line me-1"></i>WhatsApp</a>
            @unless ($sale->isVoided())
                @if ($canReturn)
                    <a href="{{ route('shop.pos', ['return' => $sale->number]) }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-arrow-go-back-line me-1"></i>Return / exchange</a>
                @endif
                @can('sales.void')
                    <button type="button" class="btn btn-sm btn-light text-danger" wire:click="confirmVoid"><i class="ri-close-circle-line me-1"></i>Void</button>
                @endcan
            @endunless
        </x-slot:actions>
    </x-page-header>

    @if ($sale->isVoided())
        <div class="alert alert-danger">
            <div class="fw-semibold">Void</div>
            Voided {{ $sale->voided_at->format('j M Y, g:i a') }} by {{ $sale->voidedBy?->name ?? 'System' }}: {{ $sale->void_reason }}.
            Its items went back into stock, the money taken came back out of its accounts, and anything on the customer’s account came off.
        </div>
    @endif

    <div class="row g-4">
        <div class="col-xxl-8">
            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr class="fs-13">
                                    <th scope="col" class="ps-4">Item</th>
                                    <th scope="col" class="text-end">Quantity</th>
                                    <th scope="col" class="text-end">Price</th>
                                    @if ($hasDiscounts) <th scope="col" class="text-end">Disc.</th> @endif
                                    @if ($hasTax) <th scope="col" class="text-end">GST</th> @endif
                                    <th scope="col" class="text-end pe-4">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($sale->items as $item)
                                    <tr wire:key="item-{{ $item->id }}" class="fs-13">
                                        <td class="ps-4">
                                            <a href="{{ route('shop.products.show', $item->variant->product_id) }}" wire:navigate class="fw-semibold text-body">{{ $item->item_name }}</a>
                                            @if ($item->classSet) <div class="fs-12 text-muted"><i class="ri-git-repository-line"></i> {{ $item->classSet->title() }}</div> @endif
                                            @if (\App\Support\Decimal::isPositive($item->returned_quantity))
                                                <div class="fs-12 text-warning">{{ qty(\App\Support\Decimal::div($item->returned_quantity, $item->factor)) }} {{ $item->unit_label }} returned</div>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">{{ qty($item->quantity) }} {{ $item->unit_label }}</td>
                                        <td class="text-end text-nowrap">
                                            {{ money($item->unit_price) }}
                                            @if ($item->isPriceChanged()) <div class="fs-12 text-warning" title="Price changed at the till">list {{ money($item->list_price) }}</div> @endif
                                        </td>
                                        @if ($hasDiscounts) <td class="text-end text-nowrap">{{ \App\Support\Decimal::isPositive($item->discount) ? money($item->discount) : '' }}</td> @endif
                                        @if ($hasTax) <td class="text-end text-nowrap">{{ \App\Support\Decimal::isPositive($item->tax_rate) ? qty($item->tax_rate).'%' : '' }}</td> @endif
                                        <td class="text-end text-nowrap fw-semibold pe-4">{{ money($item->line_total) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="fs-13">
                                @php($span = 3 + ($hasDiscounts ? 1 : 0) + ($hasTax ? 1 : 0))
                                <tr><td colspan="{{ $span }}" class="text-end text-muted">Items</td><td class="text-end pe-4">{{ money($sale->subtotal) }}</td></tr>
                                @if (\App\Support\Decimal::isPositive($sale->discount))
                                    <tr><td colspan="{{ $span }}" class="text-end text-muted">Bill discount</td><td class="text-end pe-4">−{{ money($sale->discount) }}</td></tr>
                                @endif
                                @if ($hasTax)
                                    <tr><td colspan="{{ $span }}" class="text-end text-muted">GST{{ $sale->tax_inclusive ? ' (included)' : '' }}{{ $sale->tax_rate !== null ? ' at '.qty($sale->tax_rate).'%' : '' }}</td><td class="text-end pe-4">{{ money($sale->tax) }}</td></tr>
                                @endif
                                <tr class="fw-semibold"><td colspan="{{ $span }}" class="text-end">Total</td><td @class(['text-end fs-5 pe-4', 'text-decoration-line-through' => $sale->isVoided()])>{{ money($sale->total) }}</td></tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            @if ($sale->exchangeReturn)
                <div class="card">
                    <div class="card-header hstack">
                        <h6 class="card-title mb-0 flex-grow-1">Exchanged for goods brought back</h6>
                        <a href="{{ route('shop.sale-returns.show', $sale->exchangeReturn) }}" wire:navigate class="fs-13">{{ $sale->exchangeReturn->number }}</a>
                    </div>
                    <ul class="list-group list-group-flush">
                        @foreach ($sale->exchangeReturn->items as $item)
                            <li class="list-group-item hstack fs-13">
                                <span class="flex-grow-1">{{ $item->item_name }} · {{ qty($item->quantity) }} {{ $item->unit_label }}</span>
                                <span>−{{ money($item->line_total) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <div class="col-xxl-4">
            <div class="card">
                <div class="card-body">
                    <dl class="row mb-0 fs-13">
                        <dt class="col-5 text-muted fw-normal">Customer</dt>
                        <dd class="col-7">
                            @if ($sale->customer->is_walk_in)
                                Walk-in
                            @elseif (auth()->user()->can('customers.view'))
                                <a href="{{ route('shop.customers.show', $sale->customer) }}" wire:navigate>{{ $sale->customer->name }}</a>
                            @else
                                {{ $sale->customer->name }}
                            @endif
                            <div class="text-muted fs-12">{{ $sale->price_level->label() }} prices</div>
                        </dd>
                        <dt class="col-5 text-muted fw-normal">Date</dt><dd class="col-7">{{ $sale->sale_date->format('j M Y') }}, {{ $sale->created_at->format('g:i a') }}</dd>
                        @if ($sale->salesOrder)
                            <dt class="col-5 text-muted fw-normal">Delivery for</dt>
                            <dd class="col-7"><a href="{{ route('shop.orders.show', $sale->salesOrder) }}" wire:navigate>{{ $sale->salesOrder->number }}</a></dd>
                        @endif
                        <dt class="col-5 text-muted fw-normal">Sold by</dt><dd class="col-7">{{ $sale->user?->name ?? 'System' }}@if ($sale->shift) · <a href="{{ route('shop.shifts.show', $sale->shift) }}" wire:navigate>{{ $sale->shift->title() }}</a>@endif</dd>
                        @if ($sale->note) <dt class="col-12 text-muted fw-normal mt-2">Note</dt><dd class="col-12 mb-0">{{ $sale->note }}</dd> @endif
                    </dl>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h6 class="card-title mb-0">Paid</h6></div>
                <ul class="list-group list-group-flush fs-13">
                    @foreach ($sale->payments as $payment)
                        <li class="list-group-item hstack">
                            <span class="flex-grow-1">{{ $payment->label() }}@if ($payment->reference_no) <span class="text-muted">· {{ $payment->reference_no }}</span>@endif</span>
                            <span>{{ money($payment->amount) }}</span>
                        </li>
                    @endforeach
                    @if ($sale->tendered !== null && \App\Support\Decimal::isPositive($sale->change_due))
                        <li class="list-group-item hstack text-muted"><span class="flex-grow-1">Cash given {{ money($sale->tendered) }}, change</span><span>{{ money($sale->change_due) }}</span></li>
                    @endif
                    @if (\App\Support\Decimal::isPositive($sale->exchange_credit))
                        <li class="list-group-item hstack"><span class="flex-grow-1">Goods brought back</span><span>{{ money($sale->exchange_credit) }}</span></li>
                    @endif
                    @if (\App\Support\Decimal::isPositive($sale->credit))
                        <li class="list-group-item hstack"><span class="flex-grow-1">On the customer’s account</span><span class="text-danger">{{ money($sale->credit) }}</span></li>
                    @endif
                    @if ($sale->payments->isEmpty() && ! \App\Support\Decimal::isPositive($sale->credit) && ! \App\Support\Decimal::isPositive($sale->exchange_credit))
                        <li class="list-group-item text-muted">Nothing (a free sale)</li>
                    @endif
                </ul>
            </div>

            @if ($sale->returns->isNotEmpty())
                <div class="card">
                    <div class="card-header"><h6 class="card-title mb-0">Returns</h6></div>
                    <ul class="list-group list-group-flush">
                        @foreach ($sale->returns as $return)
                            <li class="list-group-item hstack gap-2 fs-13" wire:key="return-{{ $return->id }}">
                                <div class="flex-grow-1">
                                    <a href="{{ route('shop.sale-returns.show', $return) }}" wire:navigate class="fw-semibold">{{ $return->number }}</a>
                                    @if ($return->isVoided()) <span class="badge bg-danger-subtle text-danger ms-1">Void</span> @endif
                                    <div class="text-muted fs-12">{{ $return->return_date->format('j M Y') }}</div>
                                </div>
                                <span @class(['text-nowrap', 'text-decoration-line-through text-muted' => $return->isVoided()])>{{ money($return->total) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <p class="text-muted fs-12">Sales can’t be edited. Take items back with Return / exchange at the till; void a sale entered by mistake.</p>
        </div>
    </div>

    @include('livewire.shop.partials.void-modal', [
        'number' => $sale->number,
        'effect' => 'Its items go back into stock, '.money($sale->paid).' comes back out of the accounts it was paid into'
            .(\App\Support\Decimal::isPositive($sale->credit) ? ' and '.money($sale->credit).' comes off '.$sale->customer->name.'’s account' : '').'.'
            .($sale->exchangeReturn ? ' The exchange’s return ('.$sale->exchangeReturn->number.') is voided with it.' : '')
            .($sale->salesOrder ? ' Its items can be delivered again on '.$sale->salesOrder->number.'.' : ''),
        'payments' => [],
    ])
</div>
