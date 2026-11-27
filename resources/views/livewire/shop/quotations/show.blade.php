<div>
    <x-page-header :title="$quotation->number" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Quotations' => route('shop.quotations.index'), $quotation->number => null]">
        <x-slot:actions>
            <a href="{{ route('shop.quotations.print', $quotation) }}" target="_blank" class="btn btn-sm btn-light"><i class="ri-printer-line me-1"></i>Print</a>
            @if ($quotation->isOpen())
                <button type="button" class="btn btn-sm btn-light text-danger" wire:click="cancel" wire:confirm="Cancel {{ $quotation->number }}?"><i class="ri-close-circle-line me-1"></i>Cancel</button>
                <a href="{{ route('shop.quotations.edit', $quotation) }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-edit-line me-1"></i>Edit</a>
                <button type="button" class="btn btn-sm btn-primary" wire:click="convert" wire:confirm="Make a sales order from {{ $quotation->number }} at these prices?">
                    <i class="ri-file-list-2-line me-1"></i>Make it an order
                </button>
            @endif
        </x-slot:actions>
    </x-page-header>

    @if ($quotation->salesOrder)
        <div class="alert alert-success fs-13">Ordered: <a href="{{ route('shop.orders.show', $quotation->salesOrder) }}" wire:navigate class="fw-semibold">{{ $quotation->salesOrder->number }}</a>.</div>
    @elseif ($quotation->isExpired())
        <div class="alert alert-warning fs-13">Valid until {{ $quotation->valid_until->format('j M Y') }}: it has expired, but can still be edited or ordered.</div>
    @elseif ($quotation->status === \App\Enums\QuotationStatus::Cancelled)
        <div class="alert alert-secondary fs-13">Cancelled.</div>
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
                                    <th scope="col" class="text-end">Disc.</th>
                                    <th scope="col" class="text-end pe-4">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($quotation->items as $item)
                                    <tr class="fs-13" wire:key="item-{{ $item->id }}">
                                        <td class="ps-4 fw-semibold">{{ $item->item_name }}</td>
                                        <td class="text-end text-nowrap">{{ qty($item->quantity) }} {{ $item->unit_label }}</td>
                                        <td class="text-end text-nowrap">{{ money($item->unit_price) }}</td>
                                        <td class="text-end text-nowrap">{{ \App\Support\Decimal::isPositive($item->discount_percent) ? qty($item->discount_percent).'%' : '' }}</td>
                                        <td class="text-end text-nowrap fw-semibold pe-4">{{ money($item->line_total) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="fs-13">
                                @if (\App\Support\Decimal::isPositive($quotation->discount))
                                    <tr><td colspan="4" class="text-end text-muted">Discounts given</td><td class="text-end pe-4">{{ money($quotation->discount) }}</td></tr>
                                @endif
                                @if (\App\Support\Decimal::isPositive($quotation->tax))
                                    <tr><td colspan="4" class="text-end text-muted">GST{{ $quotation->tax_inclusive ? ' (included)' : '' }}</td><td class="text-end pe-4">{{ money($quotation->tax) }}</td></tr>
                                @endif
                                <tr class="fw-semibold"><td colspan="4" class="text-end">Total</td><td class="text-end fs-5 pe-4">{{ money($quotation->total) }}</td></tr>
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
                        <dt class="col-5 text-muted fw-normal">For</dt>
                        <dd class="col-7">@can('customers.view')<a href="{{ route('shop.customers.show', $quotation->customer) }}" wire:navigate>{{ $quotation->customer->name }}</a>@else{{ $quotation->customer->name }}@endcan</dd>
                        <dt class="col-5 text-muted fw-normal">Date</dt><dd class="col-7">{{ $quotation->quote_date->format('j M Y') }}</dd>
                        <dt class="col-5 text-muted fw-normal">Valid until</dt><dd class="col-7">{{ $quotation->valid_until?->format('j M Y') ?? '—' }}</dd>
                        <dt class="col-5 text-muted fw-normal">Prices</dt><dd class="col-7">{{ $quotation->price_level->label() }}</dd>
                        <dt class="col-5 text-muted fw-normal">Status</dt><dd class="col-7"><span class="badge {{ $quotation->status->badgeClass() }}">{{ $quotation->status->label() }}</span></dd>
                        <dt class="col-5 text-muted fw-normal">Made by</dt><dd class="col-7">{{ $quotation->user?->name ?? 'System' }}</dd>
                        @if ($quotation->note) <dt class="col-12 text-muted fw-normal mt-2">Terms and notes</dt><dd class="col-12 mb-0">{!! nl2br(e($quotation->note)) !!}</dd> @endif
                    </dl>
                </div>
            </div>
            <p class="text-muted fs-12">A quotation moves no stock or money. Make it an order when the school agrees; the order is then delivered in parts.</p>
        </div>
    </div>
</div>
