<div>
    <x-page-header :title="$bill->number" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Purchase bills' => route('shop.purchases.index'), $bill->number => null]">
        <x-slot:actions>
            @unless ($bill->isVoided())
                <button type="button" class="btn btn-sm btn-light text-danger" wire:click="confirmVoid"><i class="ri-close-circle-line me-1"></i>Void</button>
                @if ($canReturn)
                    <a href="{{ route('shop.purchase-returns.create', ['bill' => $bill->id]) }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-arrow-go-back-line me-1"></i>Return items</a>
                @endif
                @if ($bill->supplier->is_active)
                    <a href="{{ route('shop.payments.create', ['kind' => 'supplier', 'supplier' => $bill->supplier_id, 'bill' => $bill->id]) }}" wire:navigate class="btn btn-sm btn-primary"><i class="ri-send-plane-line me-1"></i>Pay supplier</a>
                @endif
            @endunless
        </x-slot:actions>
    </x-page-header>

    @if ($bill->isVoided())
        <div class="alert alert-danger">
            <div class="fw-semibold">Void</div>
            Voided {{ $bill->voided_at->format('j M Y, g:i a') }} by {{ $bill->voidedBy?->name ?? 'System' }}: {{ $bill->void_reason }}.
            Its items came back out of stock and its total came off the supplier’s account.
            @if ($activePayments->isNotEmpty())
                Payments made with it still stand ({{ $activePayments->pluck('number')->implode(', ') }}); void them too if the money never changed hands.
            @endif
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
                                    <th scope="col" class="text-end">Cost each</th>
                                    <th scope="col" class="text-end">Disc.</th>
                                    <th scope="col" class="text-end">Total</th>
                                    <th scope="col" class="text-end pe-4" title="Cost of one piece (or sheet) after the bill’s discount and charges">Landed cost</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($bill->items as $item)
                                    <tr wire:key="item-{{ $item->id }}" class="fs-13">
                                        <td class="ps-4">
                                            <a href="{{ route('shop.products.show', $item->variant->product_id) }}" wire:navigate class="fw-semibold text-body">{{ $item->variant->product->name }}</a>
                                            @if ($item->variant->label() !== '') <span class="text-muted">— {{ $item->variant->label() }}</span> @endif
                                            <div class="fs-12 text-muted font-monospace">{{ $item->variant->sku }}</div>
                                            @if (\App\Support\Decimal::isPositive($item->returned_quantity))
                                                <div class="fs-12 text-warning">{{ qty($item->returned_quantity) }} {{ $item->variant->product->baseUnit->short_name }} returned</div>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">
                                            {{ qty($item->quantity) }} {{ $item->unit_label }}
                                            @if (\App\Support\Decimal::cmp($item->factor, 1) !== 0)
                                                <div class="fs-12 text-muted">{{ qty($item->base_quantity) }} {{ $item->variant->product->baseUnit->short_name }}</div>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">{{ money($item->unit_cost) }}</td>
                                        <td class="text-end text-nowrap">{{ \App\Support\Decimal::isZero($item->discount_percent) ? '' : qty($item->discount_percent).'%' }}</td>
                                        <td class="text-end text-nowrap fw-semibold">{{ money($item->line_total) }}</td>
                                        <td class="text-end text-nowrap pe-4 text-muted">{{ money($item->landed_cost) }} <span class="fs-12">/ {{ $item->variant->product->baseUnit->short_name }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="fs-13">
                                <tr><td colspan="4" class="text-end text-muted">Items</td><td class="text-end">{{ money($bill->subtotal) }}</td><td></td></tr>
                                @if (\App\Support\Decimal::isPositive($bill->discount))
                                    <tr><td colspan="4" class="text-end text-muted">Bill discount</td><td class="text-end">−{{ money($bill->discount) }}</td><td></td></tr>
                                @endif
                                @if (\App\Support\Decimal::isPositive($bill->other_charges))
                                    <tr><td colspan="4" class="text-end text-muted">Freight &amp; other charges</td><td class="text-end">{{ money($bill->other_charges) }}</td><td></td></tr>
                                @endif
                                <tr class="fw-semibold"><td colspan="4" class="text-end">Bill total</td><td @class(['text-end fs-5', 'text-decoration-line-through' => $bill->isVoided()])>{{ money($bill->total) }}</td><td></td></tr>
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
                        <dt class="col-5 text-muted fw-normal">Supplier</dt>
                        <dd class="col-7"><a href="{{ route('shop.suppliers.show', $bill->supplier) }}" wire:navigate>{{ $bill->supplier->name }}</a></dd>
                        <dt class="col-5 text-muted fw-normal">Bill date</dt><dd class="col-7">{{ $bill->bill_date->format('j M Y') }}</dd>
                        @if ($bill->supplier_invoice_no) <dt class="col-5 text-muted fw-normal">Their bill no.</dt><dd class="col-7">{{ $bill->supplier_invoice_no }}</dd> @endif
                        <dt class="col-5 text-muted fw-normal">Paid with it</dt><dd class="col-7">{{ \App\Support\Decimal::isPositive($paid) ? money($paid) : 'Nothing (on credit)' }}</dd>
                        <dt class="col-5 text-muted fw-normal">Supplier balance</dt><dd class="col-7"><x-party-balance :amount="$bill->supplier->balance" supplier /></dd>
                        <dt class="col-5 text-muted fw-normal">Entered by</dt><dd class="col-7">{{ $bill->user?->name ?? 'System' }}, {{ $bill->created_at->format('j M Y, g:i a') }}</dd>
                        @if ($bill->note) <dt class="col-12 text-muted fw-normal mt-2">Note</dt><dd class="col-12 mb-0">{{ $bill->note }}</dd> @endif
                    </dl>
                </div>
            </div>

            @if ($bill->payments->isNotEmpty())
                <div class="card">
                    <div class="card-header"><h6 class="card-title mb-0">Payments</h6></div>
                    <ul class="list-group list-group-flush">
                        @foreach ($bill->payments as $payment)
                            <li class="list-group-item hstack gap-2 fs-13" wire:key="payment-{{ $payment->id }}">
                                <div class="flex-grow-1">
                                    <a href="{{ route('shop.payments.show', $payment) }}" wire:navigate class="fw-semibold">{{ $payment->number }}</a>
                                    @if ($payment->isVoided()) <span class="badge bg-danger-subtle text-danger ms-1">Void</span> @endif
                                    <div class="text-muted fs-12">{{ $payment->payment_date->format('j M Y') }} · {{ $payment->account->name }}</div>
                                </div>
                                <span @class(['text-nowrap', 'text-decoration-line-through text-muted' => $payment->isVoided()])>{{ money($payment->amount) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($bill->returns->isNotEmpty())
                <div class="card">
                    <div class="card-header"><h6 class="card-title mb-0">Returns</h6></div>
                    <ul class="list-group list-group-flush">
                        @foreach ($bill->returns as $return)
                            <li class="list-group-item hstack gap-2 fs-13" wire:key="return-{{ $return->id }}">
                                <div class="flex-grow-1">
                                    <a href="{{ route('shop.purchase-returns.show', $return) }}" wire:navigate class="fw-semibold">{{ $return->number }}</a>
                                    @if ($return->isVoided()) <span class="badge bg-danger-subtle text-danger ms-1">Void</span> @endif
                                    <div class="text-muted fs-12">{{ $return->return_date->format('j M Y') }}</div>
                                </div>
                                <span @class(['text-nowrap', 'text-decoration-line-through text-muted' => $return->isVoided()])>{{ money($return->total) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <p class="text-muted fs-12">Bills can’t be edited. If this one is wrong, void it and enter it again; to send items back, use Return items.</p>
        </div>
    </div>

    @include('livewire.shop.partials.void-modal', [
        'number' => $bill->number,
        'effect' => 'Its items come back out of stock and '.money($bill->total).' comes off what you owe '.$bill->supplier->name.'.',
        'payments' => $activePayments,
    ])
</div>
