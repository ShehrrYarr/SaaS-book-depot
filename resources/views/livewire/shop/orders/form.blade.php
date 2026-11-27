<div>
    <x-page-header :title="$heading" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), $listLabel => $listRoute, $heading => null]" />

    {{-- Enter in a field never saves the whole form: scanners send Enter after every barcode. --}}
    <form wire:submit="save" novalidate x-data x-on:keydown.enter="$event.target.matches('input') && $event.preventDefault()">
        <div class="row g-4">
            <div class="col-xxl-8">
                <div class="card">
                    <div class="card-header">
                        <x-item-picker placeholder="Scan a barcode or search items to add" />
                        @error('lines') <div class="text-danger fs-13 mt-2">{{ $message }}</div> @enderror
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light">
                                    <tr class="fs-13">
                                        <th scope="col" class="ps-4">Item</th>
                                        <th scope="col" style="width: 9rem">Unit</th>
                                        <th scope="col" style="width: 6.5rem">Quantity</th>
                                        <th scope="col" style="width: 8rem">Price</th>
                                        <th scope="col" style="width: 5.5rem">Disc. %</th>
                                        <th scope="col" class="text-end" style="width: 8rem">Amount</th>
                                        <th scope="col" class="pe-4"><span class="visually-hidden">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($lines as $i => $line)
                                        @php
                                            $variant = $variants[$line['variant_id']] ?? null;
                                            $delivered = \App\Support\Decimal::isPositive($line['delivered']);
                                        @endphp
                                        @if ($variant)
                                            <tr wire:key="line-{{ $line['key'] }}">
                                                <td class="ps-4">
                                                    <span class="fw-semibold">{{ $variant->product->name }}</span>
                                                    @if ($variant->label() !== '') <span class="text-muted">— {{ $variant->label() }}</span> @endif
                                                    <div class="fs-12 text-muted">
                                                        <span class="font-monospace">{{ $variant->sku }}</span>
                                                        @if ($variant->product->track_stock) · {{ qty($variant->onHand()) }} {{ $variant->product->baseUnit->short_name }} in stock @endif
                                                        @if ($delivered) · <span class="text-success">{{ qty($line['delivered']) }} delivered</span> @endif
                                                    </div>
                                                </td>
                                                <td>
                                                    <select wire:model.live="lines.{{ $i }}.unit_id" aria-label="Unit" @disabled($delivered) class="form-select form-select-sm">
                                                        @foreach ($variant->units as $option)
                                                            <option value="{{ $option->id }}">{{ $option->label() }}</option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                                <td><x-form.cell name="lines.{{ $i }}.quantity" label="Quantity" inputmode="decimal" live /></td>
                                                <td><x-form.cell name="lines.{{ $i }}.unit_price" label="Price" inputmode="decimal" live /></td>
                                                <td><x-form.cell name="lines.{{ $i }}.discount_percent" label="Discount %" inputmode="decimal" placeholder="0" live /></td>
                                                <td class="text-end text-nowrap fw-semibold">{{ $totals ? money($totals['lines'][$i]['line_total'] ?? 0) : '—' }}</td>
                                                <td class="pe-4 text-end">
                                                    @unless ($delivered)
                                                        <button type="button" class="btn btn-sm btn-light text-danger" wire:click="removeLine({{ $i }})" aria-label="Remove item" x-tooltip="'Remove'"><i class="ri-close-line"></i></button>
                                                    @endunless
                                                </td>
                                            </tr>
                                        @endif
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-muted py-6">
                                                <i class="ri-file-list-3-line fs-3 d-block mb-2"></i>
                                                Scan or search the items. Prices start at the customer’s price level; change any line’s price or discount as agreed.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @if (count($lines) > 1)
                        <div class="card-footer hstack gap-2 justify-content-end">
                            <label for="f-allDiscount" class="fs-13 text-muted mb-0">Discount on every line</label>
                            <div class="input-group input-group-sm" style="width: 7rem">
                                <input type="text" id="f-allDiscount" inputmode="decimal" wire:model="allDiscount" @class(['form-control', 'is-invalid' => $errors->has('allDiscount')])>
                                <span class="input-group-text">%</span>
                            </div>
                            <button type="button" class="btn btn-sm btn-light" wire:click="applyDiscountToAll">Apply</button>
                        </div>
                    @endif
                </div>

                <div class="card">
                    <div class="card-body">
                        <label class="form-label" for="f-note">{{ $kind === 'quotation' ? 'Terms and notes (printed)' : 'Note (printed)' }}</label>
                        <textarea id="f-note" rows="3" wire:model="note" maxlength="1000" dir="auto" @class(['form-control', 'is-invalid' => $errors->has('note')])
                                  placeholder="{{ $kind === 'quotation' ? 'e.g. Prices include delivery to the school. 50% advance with the order.' : '' }}"></textarea>
                        @error('note') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            <div class="col-xxl-4">
                <div class="card">
                    <div class="card-body vstack gap-4">
                        <div>
                            <label class="form-label" for="f-customer">Customer or school<span class="text-danger ms-1">*</span></label>
                            <div wire:key="customer-select" wire:ignore x-data="choices({ searchPlaceholderValue: 'Type to search…' })">
                                <select id="f-customer" wire:model.live="customerId">
                                    <option value="">Choose…</option>
                                    @foreach ($customers as $option)
                                        <option value="{{ $option->id }}" @selected((string) $option->id === $customerId)>{{ $option->name }}{{ $option->city ? ' — '.$option->city : '' }}{{ $option->type->value === 'school' ? ' (school)' : '' }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @error('customerId') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            @if ($customer)
                                <div class="form-text">{{ $customer->price_level->label() }} prices · <x-party-balance :amount="$customer->balance" /></div>
                            @endif
                        </div>
                        <div class="row g-3">
                            <div class="col-6"><x-form.date name="date" label="Date" required /></div>
                            <div class="col-6"><x-form.date name="secondDate" :label="$secondDateLabel" :future="true" /></div>
                        </div>
                        <div>
                            <label class="form-label" for="f-taxRate">GST for the whole document</label>
                            <div class="input-group">
                                <input type="text" id="f-taxRate" inputmode="decimal" wire:model.live.debounce.400ms="taxRate" placeholder="Each item’s own" @class(['form-control', 'is-invalid' => $errors->has('taxRate')])>
                                <span class="input-group-text">%</span>
                                @error('taxRate') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        @if ($totals)
                            <dl class="row mb-0 fs-13 gy-2">
                                <dt class="col-6 text-muted fw-normal">Items ({{ count($lines) }})</dt>
                                <dd class="col-6 text-end mb-0">{{ money(\App\Support\Decimal::add($totals['subtotal'], $totals['discount'])) }}</dd>
                                @if (\App\Support\Decimal::isPositive($totals['discount']))
                                    <dt class="col-6 text-muted fw-normal">Discounts</dt>
                                    <dd class="col-6 text-end mb-0">−{{ money($totals['discount']) }}</dd>
                                @endif
                                @if (\App\Support\Decimal::isPositive($totals['tax']))
                                    <dt class="col-6 text-muted fw-normal">GST</dt>
                                    <dd class="col-6 text-end mb-0">{{ money($totals['tax']) }}</dd>
                                @endif
                                <dt class="col-6 fw-semibold border-top pt-2">Total</dt>
                                <dd class="col-6 text-end fw-semibold fs-5 border-top pt-2 mb-0">{{ money($totals['total']) }}</dd>
                            </dl>
                        @else
                            <div class="text-muted fs-13">Totals appear once every quantity, price and discount is a number.</div>
                        @endif
                    </div>
                </div>

                <div class="hstack gap-2 justify-content-end">
                    <a href="{{ $cancelUrl }}" wire:navigate class="btn btn-light">Cancel</a>
                    <button type="submit" class="btn btn-primary" @disabled(empty($lines)) wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading wire:target="save" class="spinner-border spinner-border-sm me-1" role="status"></span>
                        Save {{ $kind === 'quotation' ? 'quotation' : 'order' }}
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
