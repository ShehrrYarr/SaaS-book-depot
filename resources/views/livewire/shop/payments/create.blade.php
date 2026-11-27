<div>
    @php
        $listUrl = route('shop.payments.index', ['kind' => $isSupplier ? 'supplier' : 'customer']);
        $listLabel = $isSupplier ? 'Supplier payments' : 'Payments received';
        $who = $isSupplier ? 'Supplier' : 'Customer or school';
    @endphp

    <x-page-header :title="$pageTitle" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), $listLabel => $listUrl, 'New' => null]" />

    <form wire:submit="save" novalidate>
        <div class="row g-4">
            <div class="col-xl-7 col-xxl-6">
                <div class="card">
                    <div class="card-body vstack gap-4">
                        @if ($canRefund)
                            <div class="btn-group" role="group" aria-label="Payment or refund">
                                <input type="radio" class="btn-check" id="kind-usual" value="0" wire:model.live="refund">
                                <label class="btn btn-sm btn-outline-primary" for="kind-usual">{{ $isSupplier ? 'Payment to supplier' : 'Payment received' }}</label>
                                <input type="radio" class="btn-check" id="kind-refund" value="1" wire:model.live="refund">
                                <label class="btn btn-sm btn-outline-primary" for="kind-refund">{{ $isSupplier ? 'Refund from supplier' : 'Refund to customer' }}</label>
                            </div>
                        @endif

                        <div>
                            <label class="form-label" for="f-party">{{ $who }}<span class="text-danger ms-1">*</span></label>
                            <div wire:ignore x-data="choices({ searchPlaceholderValue: 'Type to search…' })">
                                <select id="f-party" wire:model.live="partyId">
                                    <option value="">Choose…</option>
                                    @foreach ($parties as $option)
                                        <option value="{{ $option->id }}" @selected((string) $option->id === $partyId)>{{ $option->name }}{{ $option->city ? ' — '.$option->city : '' }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @error('partyId') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            @if ($party)
                                <div class="form-text hstack gap-2">
                                    <span>Balance now:</span>
                                    <x-party-balance :amount="$party->balance" :supplier="$isSupplier" class="d-inline-flex gap-1 align-items-baseline" />
                                    <a href="{{ $party->showUrl() }}" wire:navigate class="ms-auto">Open account</a>
                                </div>
                            @endif
                        </div>

                        @if ($order && ! $refund)
                            <div class="alert alert-light border mb-0 fs-13">
                                An advance against order <a href="{{ route('shop.orders.show', $order) }}" wire:navigate class="fw-semibold">{{ $order->number }}</a>
                                ({{ money($order->total) }}). It goes on the customer’s account now; deliveries are charged against it.
                            </div>
                        @endif

                        @if ($bill)
                            <div class="alert alert-light border mb-0 fs-13">
                                Against bill <a href="{{ route('shop.purchases.show', $bill) }}" wire:navigate class="fw-semibold">{{ $bill->number }}</a>
                                of {{ $bill->bill_date->format('j M Y') }} ({{ money($bill->total) }}). The payment goes on the supplier’s account like any other.
                            </div>
                        @endif

                        <div class="row g-4">
                            <div class="col-md-6">
                                <x-form.input name="amount" label="Amount" prefix="Rs." inputmode="decimal" required live />
                            </div>
                            <div class="col-md-6">
                                <x-form.date name="date" label="Date" required />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="f-paidVia">{{ $isSupplier !== $refund ? 'Paid from' : 'Received in' }}<span class="text-danger ms-1">*</span></label>
                                <select id="f-paidVia" wire:model="paidVia" @class(['form-select', 'is-invalid' => $errors->has('paidVia')])>
                                    @foreach ($options as $option)
                                        <option value="{{ $option['key'] }}">{{ $option['label'] }}</option>
                                    @endforeach
                                </select>
                                @error('paidVia') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <x-form.input name="referenceNo" label="Reference" maxlength="60" placeholder="Bank or transaction ID" />
                            </div>
                            @unless ($refund)
                                <div class="col-md-6">
                                    <x-form.input name="discount" label="Discount" prefix="Rs." inputmode="decimal" placeholder="0" live
                                                  :hint="$isSupplier ? 'Knocked off by the supplier when you settle.' : 'Knocked off when they settle, e.g. rounding off.'" />
                                </div>
                            @endunless
                            <div class="col-12">
                                <label class="form-label" for="f-note">Note</label>
                                <textarea id="f-note" rows="2" wire:model="note" maxlength="500" @class(['form-control', 'is-invalid' => $errors->has('note')])></textarea>
                                @error('note') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-5 col-xxl-4">
                <div class="card">
                    <div class="card-body">
                        <h6 class="mb-3">Summary</h6>
                        @if ($party)
                            <dl class="row mb-0 fs-13">
                                <dt class="col-6 text-muted fw-normal">{{ $isSupplier ? 'You owe now' : 'They owe now' }}</dt>
                                <dd class="col-6 text-end">{{ money($party->balance) }}</dd>
                                <dt class="col-6 text-muted fw-normal">{{ $refund ? 'Refund' : 'Payment' }}{{ ! $refund && $discount !== '' ? ' + discount' : '' }}</dt>
                                <dd class="col-6 text-end">{{ $refund ? '+' : '−' }}{{ money(\App\Support\Decimal::abs(\App\Support\Decimal::sub($balanceAfter, $party->balance))) }}</dd>
                                <dt class="col-6 fw-semibold border-top pt-2">After this</dt>
                                <dd class="col-6 text-end fw-semibold border-top pt-2"><x-party-balance :amount="$balanceAfter" :supplier="$isSupplier" /></dd>
                            </dl>
                        @else
                            <p class="text-muted fs-13 mb-0">Choose {{ $isSupplier ? 'a supplier' : 'who is paying' }} to see their balance.</p>
                        @endif
                    </div>
                </div>
                <div class="hstack gap-2 justify-content-end">
                    <a href="{{ $listUrl }}" wire:navigate class="btn btn-light">Cancel</a>
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading wire:target="save" class="spinner-border spinner-border-sm me-1" role="status"></span>
                        Save {{ $refund ? 'refund' : 'payment' }}
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
