<div>
    <x-page-header :title="'Deliver '.$order->number" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Sales orders' => route('shop.orders.index'), $order->number => route('shop.orders.show', $order), 'Deliver' => null]" />

    <form wire:submit="save" novalidate x-data x-on:keydown.enter="$event.target.matches('input') && $event.preventDefault()">
        <div class="row g-4">
            <div class="col-xxl-8">
                <div class="card">
                    <div class="card-header hstack">
                        <div class="flex-grow-1">
                            <h6 class="card-title mb-0">What goes out now</h6>
                            <p class="text-muted fs-13 mb-0">Starts with everything that’s left; change or clear the lines that aren’t going.</p>
                        </div>
                        <button type="button" class="btn btn-sm btn-light" x-on:click="$root.querySelectorAll('[data-qty]').forEach(input => { input.value = ''; input.dispatchEvent(new Event('input')); })">Clear all</button>
                    </div>
                    @error('quantities') <div class="alert alert-danger rounded-0 mb-0 fs-13">{{ $message }}</div> @enderror
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light">
                                    <tr class="fs-13">
                                        <th scope="col" class="ps-4">Item</th>
                                        <th scope="col" class="text-end">Ordered</th>
                                        <th scope="col" class="text-end">Left</th>
                                        <th scope="col" class="text-end">In stock</th>
                                        <th scope="col" class="pe-4" style="width: 9rem">Deliver now</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($order->items as $item)
                                        @php($left = $item->remainingQuantity())
                                        <tr class="fs-13" wire:key="item-{{ $item->id }}">
                                            <td class="ps-4 fw-semibold">{{ $item->item_name }}</td>
                                            <td class="text-end text-nowrap">{{ qty($item->quantity) }} {{ $item->unit_label }}</td>
                                            <td class="text-end text-nowrap">{{ qty($left) }}</td>
                                            <td class="text-end text-nowrap text-muted">
                                                @if ($item->variant->product->track_stock)
                                                    {{ qty($item->variant->onHand()) }} {{ $item->variant->product->baseUnit->short_name }}
                                                @else — @endif
                                            </td>
                                            <td class="pe-4">
                                                @if (\App\Support\Decimal::isPositive($left))
                                                    <div class="input-group input-group-sm">
                                                        <input type="text" inputmode="decimal" data-qty wire:model.live.debounce.400ms="quantities.{{ $item->id }}" aria-label="Deliver now: {{ $item->item_name }}"
                                                               @class(['form-control', 'is-invalid' => $errors->has('quantities.'.$item->id)])>
                                                        <span class="input-group-text">{{ $item->unit_label }}</span>
                                                        @error('quantities.'.$item->id) <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                    </div>
                                                @else
                                                    <span class="text-success fs-12"><i class="ri-check-line"></i> Delivered</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xxl-4">
                <div class="card">
                    <div class="card-body vstack gap-3">
                        <div class="hstack">
                            <span class="text-muted flex-grow-1">Invoice for this delivery</span>
                            <span class="fw-semibold fs-5">{{ money($value) }}</span>
                        </div>
                        <div class="form-text mt-n2">Before GST, if any. The invoice works out the exact total.</div>
                        <x-form.date name="date" label="Delivered on" required />
                        <div>
                            <label class="form-label" for="f-paidNow">Paid on delivery</label>
                            <div class="input-group has-validation">
                                <span class="input-group-text">Rs.</span>
                                <input type="text" id="f-paidNow" inputmode="decimal" placeholder="0 (on account)" wire:model.live.debounce.400ms="paidNow" @class(['form-control', 'is-invalid' => $errors->has('paidNow')])>
                                @error('paidNow') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        @if (is_numeric($paidNow) && \App\Support\Decimal::isPositive($paidNow))
                            <div class="row g-3">
                                <div class="col-7">
                                    <label class="form-label" for="f-paidVia">Into</label>
                                    <select id="f-paidVia" wire:model="paidVia" class="form-select">
                                        @foreach ($options as $option)
                                            <option value="{{ $option['key'] }}">{{ $option['label'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-5"><x-form.input name="reference" label="Reference" maxlength="60" /></div>
                            </div>
                        @endif
                        <div class="fs-13 hstack gap-2 border-top pt-3">
                            <span class="text-muted flex-grow-1">{{ $order->customer->name }} owes now</span>
                            <x-party-balance :amount="$order->customer->balance" />
                        </div>
                        <div>
                            <label class="form-label" for="f-note">Note</label>
                            <textarea id="f-note" rows="2" wire:model="note" maxlength="500" class="form-control" placeholder="e.g. Delivered to the school office"></textarea>
                        </div>
                    </div>
                </div>
                <div class="hstack gap-2 justify-content-end">
                    <a href="{{ route('shop.orders.show', $order) }}" wire:navigate class="btn btn-light">Cancel</a>
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading wire:target="save" class="spinner-border spinner-border-sm me-1" role="status"></span>Deliver and invoice
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
