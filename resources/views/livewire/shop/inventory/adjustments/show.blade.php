<div>
    <x-page-header :title="$adjustment->number" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Adjustments' => route('shop.adjustments.index'), $adjustment->number => null]">
        <x-slot:actions>
            <a href="{{ route('shop.adjustments.create') }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-add-line me-1"></i>New adjustment</a>
        </x-slot:actions>
    </x-page-header>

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
                                    <th scope="col" class="text-end">Stock after</th>
                                    @if ($canSeeCost)
                                        <th scope="col" class="text-end">Cost each</th>
                                        <th scope="col" class="text-end pe-4">Value</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($adjustment->movements as $movement)
                                    <tr wire:key="line-{{ $movement->id }}">
                                        <td class="ps-4">
                                            <a href="{{ route('shop.products.show', $movement->variant->product_id) }}" wire:navigate class="fw-semibold text-body">{{ $movement->variant->product->name }}</a>
                                            @if ($movement->variant->label() !== '') <span class="text-muted">— {{ $movement->variant->label() }}</span> @endif
                                            <div class="fs-12 text-muted font-monospace">{{ $movement->variant->sku }}</div>
                                            @if ($movement->note) <div class="fs-12 text-muted">{{ $movement->note }}</div> @endif
                                        </td>
                                        <td @class(['text-end text-nowrap fw-semibold', 'text-success' => $movement->isIncoming(), 'text-danger' => ! $movement->isIncoming()])>
                                            {{ $movement->isIncoming() ? '+' : '' }}{{ qty($movement->quantity) }} <span class="fw-normal text-muted fs-12">{{ $movement->variant->product->baseUnit->short_name }}</span>
                                            @if ($movement->enteredAs()) <div class="fs-11 text-muted fw-normal">{{ $movement->enteredAs() }}</div> @endif
                                        </td>
                                        <td class="text-end">{{ qty($movement->balance_after) }}</td>
                                        @if ($canSeeCost)
                                            <td class="text-end">{{ money($movement->unit_cost) }}</td>
                                            <td class="text-end pe-4">{{ money($movement->costValue()) }}</td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                            @if ($canSeeCost)
                                <tfoot>
                                    <tr class="fw-semibold">
                                        <td colspan="4" class="text-end">Total at cost</td>
                                        <td class="text-end pe-4">{{ $adjustment->isIncrease() ? '' : '-' }}{{ money($adjustment->total_cost) }}</td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xxl-4">
            <div class="card">
                <div class="card-body">
                    <span @class(['badge mb-3', 'bg-success-subtle text-success' => $adjustment->isIncrease(), 'bg-danger-subtle text-danger' => $adjustment->reason->isWriteOff(), 'bg-secondary-subtle text-secondary' => ! $adjustment->isIncrease() && ! $adjustment->reason->isWriteOff()])>
                        {{ $adjustment->title() }}
                    </span>
                    <dl class="row mb-0 fs-13">
                        <dt class="col-5 text-muted fw-normal">Reason</dt><dd class="col-7">{{ $adjustment->reason->label() }}</dd>
                        <dt class="col-5 text-muted fw-normal">Date</dt><dd class="col-7">{{ $adjustment->created_at->format('j M Y, g:i a') }}</dd>
                        <dt class="col-5 text-muted fw-normal">By</dt><dd class="col-7">{{ $adjustment->user?->name ?? 'System' }}</dd>
                        <dt class="col-5 text-muted fw-normal">Items</dt><dd class="col-7">{{ $adjustment->items_count }}</dd>
                        @if ($adjustment->note)
                            <dt class="col-12 text-muted fw-normal mt-2">Note</dt><dd class="col-12 mb-0">{{ $adjustment->note }}</dd>
                        @endif
                    </dl>
                </div>
            </div>
            <p class="text-muted fs-12">Adjustments can’t be edited. To correct one, make another adjustment the other way.</p>
        </div>
    </div>
</div>
