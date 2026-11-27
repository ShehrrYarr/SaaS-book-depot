<div>
    <x-page-header :title="$return->number" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Returns' => route('shop.sale-returns.index'), $return->number => null]">
        <x-slot:actions>
            <a href="{{ route('shop.sale-returns.receipt', $return) }}" target="_blank" class="btn btn-sm btn-light"><i class="ri-printer-line me-1"></i>Receipt</a>
            <a href="{{ route('shop.sale-returns.a4', $return) }}" target="_blank" class="btn btn-sm btn-light"><i class="ri-file-text-line me-1"></i>A4</a>
            @if (! $return->customer->is_walk_in && $return->customer->phone)
                <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn btn-sm btn-success"><i class="ri-whatsapp-line me-1"></i>WhatsApp</a>
            @endif
            @if (! $return->isVoided() && ! ($return->exchangeSale && ! $return->exchangeSale->isVoided()))
                @can('sales.void')
                    <button type="button" class="btn btn-sm btn-light text-danger" wire:click="confirmVoid"><i class="ri-close-circle-line me-1"></i>Void</button>
                @endcan
            @endif
        </x-slot:actions>
    </x-page-header>

    @if ($return->isVoided())
        <div class="alert alert-danger">
            <div class="fw-semibold">Void</div>
            Voided {{ $return->voided_at->format('j M Y, g:i a') }} by {{ $return->voidedBy?->name ?? 'System' }}: {{ $return->void_reason }}.
            The items came back out of stock and the refund was reversed.
        </div>
    @elseif ($return->exchangeSale && ! $return->exchangeSale->isVoided())
        <div class="alert alert-info fs-13">Part of an exchange with <a href="{{ route('shop.sales.show', $return->exchangeSale) }}" wire:navigate>{{ $return->exchangeSale->number }}</a>. To undo it, void that sale; this return is voided with it.</div>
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
                                    <th scope="col" class="text-end">Each</th>
                                    <th scope="col" class="text-end pe-4">Value</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($return->items as $item)
                                    <tr class="fs-13" wire:key="item-{{ $item->id }}">
                                        <td class="ps-4">
                                            <a href="{{ route('shop.products.show', $item->variant->product_id) }}" wire:navigate class="fw-semibold text-body">{{ $item->item_name }}</a>
                                            @unless ($item->sale_item_id) <div class="fs-12 text-muted">Without an invoice, at the price then</div> @endunless
                                        </td>
                                        <td class="text-end text-nowrap">{{ qty($item->quantity) }} {{ $item->unit_label }}</td>
                                        <td class="text-end text-nowrap">{{ money($item->unit_price) }}</td>
                                        <td class="text-end text-nowrap fw-semibold pe-4">{{ money($item->line_total) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="fs-13">
                                @if (\App\Support\Decimal::isPositive($return->tax))
                                    <tr><td colspan="3" class="text-end text-muted">Includes GST</td><td class="text-end pe-4">{{ money($return->tax) }}</td></tr>
                                @endif
                                <tr class="fw-semibold"><td colspan="3" class="text-end">Total</td><td @class(['text-end fs-5 pe-4', 'text-decoration-line-through' => $return->isVoided()])>{{ money($return->total) }}</td></tr>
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
                        <dd class="col-7">{{ $return->customer->is_walk_in ? 'Walk-in' : $return->customer->name }}</dd>
                        <dt class="col-5 text-muted fw-normal">Against</dt>
                        <dd class="col-7">
                            @if ($return->sale) <a href="{{ route('shop.sales.show', $return->sale) }}" wire:navigate>{{ $return->sale->number }}</a> @else No invoice @endif
                        </dd>
                        <dt class="col-5 text-muted fw-normal">Date</dt><dd class="col-7">{{ $return->return_date->format('j M Y') }}, {{ $return->created_at->format('g:i a') }}</dd>
                        <dt class="col-5 text-muted fw-normal">Taken by</dt><dd class="col-7">{{ $return->user?->name ?? 'System' }}@if ($return->shift) · <a href="{{ route('shop.shifts.show', $return->shift) }}" wire:navigate>{{ $return->shift->title() }}</a>@endif</dd>
                        @if ($return->note) <dt class="col-12 text-muted fw-normal mt-2">Note</dt><dd class="col-12 mb-0">{{ $return->note }}</dd> @endif
                    </dl>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h6 class="card-title mb-0">Settled</h6></div>
                <ul class="list-group list-group-flush fs-13">
                    @foreach ($return->refunds as $refund)
                        <li class="list-group-item hstack"><span class="flex-grow-1">Refund · {{ $refund->label() }}</span><span>{{ money($refund->amount) }}</span></li>
                    @endforeach
                    @if (\App\Support\Decimal::isPositive($return->credited))
                        <li class="list-group-item hstack"><span class="flex-grow-1">Taken off {{ $return->customer->name }}’s account</span><span>{{ money($return->credited) }}</span></li>
                    @endif
                    @if (\App\Support\Decimal::isPositive($return->exchanged))
                        <li class="list-group-item hstack"><span class="flex-grow-1">Put towards {{ $return->exchangeSale?->number ?? 'the exchange' }}</span><span>{{ money($return->exchanged) }}</span></li>
                    @endif
                </ul>
            </div>
        </div>
    </div>

    @include('livewire.shop.partials.void-modal', [
        'number' => $return->number,
        'effect' => 'Its items come back out of stock'
            .(\App\Support\Decimal::isPositive($return->refunded) ? ', the '.money($return->refunded).' refund goes back into its accounts' : '')
            .(\App\Support\Decimal::isPositive($return->credited) ? ', '.money($return->credited).' goes back on '.$return->customer->name.'’s account' : '').'.',
        'payments' => [],
    ])
</div>
