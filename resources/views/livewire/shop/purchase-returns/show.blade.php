<div>
    <x-page-header :title="$return->number" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Purchase returns' => route('shop.purchase-returns.index'), $return->number => null]">
        <x-slot:actions>
            @unless ($return->isVoided())
                <button type="button" class="btn btn-sm btn-light text-danger" wire:click="confirmVoid"><i class="ri-close-circle-line me-1"></i>Void</button>
            @endunless
        </x-slot:actions>
    </x-page-header>

    @if ($return->isVoided())
        <div class="alert alert-danger">
            <div class="fw-semibold">Void</div>
            Voided {{ $return->voided_at->format('j M Y, g:i a') }} by {{ $return->voidedBy?->name ?? 'System' }}: {{ $return->void_reason }}.
            Its items went back into stock and its total back onto the supplier’s account.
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
                                    <th scope="col" class="text-end pe-4">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($return->items as $item)
                                    <tr wire:key="item-{{ $item->id }}" class="fs-13">
                                        <td class="ps-4">
                                            <a href="{{ route('shop.products.show', $item->variant->product_id) }}" wire:navigate class="fw-semibold text-body">{{ $item->variant->product->name }}</a>
                                            @if ($item->variant->label() !== '') <span class="text-muted">— {{ $item->variant->label() }}</span> @endif
                                            <div class="fs-12 text-muted font-monospace">{{ $item->variant->sku }}</div>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            {{ qty($item->quantity) }} {{ $item->unit_label }}
                                            @if (\App\Support\Decimal::cmp($item->factor, 1) !== 0)
                                                <div class="fs-12 text-muted">{{ qty($item->base_quantity) }} {{ $item->variant->product->baseUnit->short_name }}</div>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">{{ money($item->unit_cost) }}</td>
                                        <td class="text-end text-nowrap pe-4 fw-semibold">{{ money($item->line_total) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="fw-semibold">
                                    <td colspan="3" class="text-end">Return total</td>
                                    <td @class(['text-end pe-4 fs-5', 'text-decoration-line-through' => $return->isVoided()])>{{ money($return->total) }}</td>
                                </tr>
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
                        <dd class="col-7"><a href="{{ route('shop.suppliers.show', $return->supplier) }}" wire:navigate>{{ $return->supplier->name }}</a></dd>
                        <dt class="col-5 text-muted fw-normal">Date</dt><dd class="col-7">{{ $return->return_date->format('j M Y') }}</dd>
                        @if ($return->bill)
                            <dt class="col-5 text-muted fw-normal">Against</dt><dd class="col-7"><a href="{{ route('shop.purchases.show', $return->bill) }}" wire:navigate>{{ $return->bill->number }}</a></dd>
                        @endif
                        <dt class="col-5 text-muted fw-normal">Settled by</dt>
                        <dd class="col-7">
                            @forelse ($return->payments as $payment)
                                <div>
                                    Refund <a href="{{ route('shop.payments.show', $payment) }}" wire:navigate>{{ $payment->number }}</a>, {{ money($payment->amount) }} into {{ $payment->account->name }}
                                    @if ($payment->isVoided()) <span class="badge bg-danger-subtle text-danger">Void</span> @endif
                                </div>
                            @empty
                                Coming off what you owe the supplier
                            @endforelse
                        </dd>
                        <dt class="col-5 text-muted fw-normal">Supplier balance</dt><dd class="col-7"><x-party-balance :amount="$return->supplier->balance" supplier /></dd>
                        <dt class="col-5 text-muted fw-normal">Entered by</dt><dd class="col-7">{{ $return->user?->name ?? 'System' }}, {{ $return->created_at->format('j M Y, g:i a') }}</dd>
                        @if ($return->note) <dt class="col-12 text-muted fw-normal mt-2">Note</dt><dd class="col-12 mb-0">{{ $return->note }}</dd> @endif
                    </dl>
                </div>
            </div>
            <p class="text-muted fs-12">Returns can’t be edited. If this one is wrong, void it and enter it again.</p>
        </div>
    </div>

    @include('livewire.shop.partials.void-modal', [
        'number' => $return->number,
        'effect' => 'Its items go back into stock and '.money($return->total).' goes back onto what you owe '.$return->supplier->name.'.',
        'payments' => $activePayments,
    ])
</div>
