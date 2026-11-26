<div>
    <x-page-header :title="$bill ? 'Return items from '.$bill->number : 'Return to supplier'"
                   :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Purchase returns' => route('shop.purchase-returns.index'), 'New' => null]" />

    {{-- Enter in a field never saves the whole form: scanners send Enter after every barcode. --}}
    <form wire:submit="save" novalidate x-data x-on:keydown.enter="$event.target.matches('input') && $event.preventDefault()">
        <div class="row g-4">
            <div class="col-xxl-8">
                <div class="card">
                    <div class="card-header">
                        @if ($bill)
                            <div class="fs-13">
                                Items from <a href="{{ route('shop.purchases.show', $bill) }}" wire:navigate class="fw-semibold">{{ $bill->number }}</a>
                                ({{ $bill->bill_date->format('j M Y') }}). Enter how many of each go back; leave the rest blank.
                            </div>
                        @else
                            <x-item-picker placeholder="Scan a barcode or search the items going back" />
                        @endif
                        @error('lines') <div class="text-danger fs-13 mt-2">{{ $message }}</div> @enderror
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light">
                                    <tr class="fs-13">
                                        <th scope="col" class="ps-4">Item</th>
                                        <th scope="col" style="width: 9rem">Returned in</th>
                                        <th scope="col" style="width: 7rem">Quantity</th>
                                        <th scope="col" style="width: 8rem">Cost each</th>
                                        <th scope="col" class="text-end" style="width: 8rem">Total</th>
                                        <th scope="col" class="pe-4"><span class="visually-hidden">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($lines as $i => $line)
                                        @php
                                            $variant = $variants[$line['variant_id']] ?? null;
                                            $unit = $variant?->units->firstWhere('id', (int) $line['unit_id']);
                                            $billItem = $line['bill_item_id'] ? ($billItems[$line['bill_item_id']] ?? null) : null;
                                            $lineTotal = is_numeric($line['quantity']) && is_numeric($line['unit_cost']) ? \App\Support\Decimal::mul($line['quantity'], $line['unit_cost']) : null;
                                        @endphp
                                        @if ($variant)
                                            <tr wire:key="line-{{ $line['key'] }}">
                                                <td class="ps-4">
                                                    <span class="fw-semibold">{{ $variant->product->name }}</span>
                                                    @if ($variant->label() !== '') <span class="text-muted">— {{ $variant->label() }}</span> @endif
                                                    <div class="fs-12 text-muted">
                                                        {{ qty($variant->onHand()) }} {{ $variant->product->baseUnit->short_name }} in stock
                                                        @if ($billItem)
                                                            · bought {{ qty($billItem->quantity) }} {{ $billItem->unit_label }}@if (\App\Support\Decimal::isPositive($billItem->returned_quantity)), {{ qty($billItem->returned_quantity) }} {{ $variant->product->baseUnit->short_name }} already returned @endif
                                                        @endif
                                                    </div>
                                                </td>
                                                <td>
                                                    @if ($billItem)
                                                        <span class="fs-13">{{ $unit?->label() ?? $billItem->unit_label }}</span>
                                                    @else
                                                        <select wire:model.live="lines.{{ $i }}.unit_id" aria-label="Returned in"
                                                                @class(['form-select form-select-sm', 'is-invalid' => $errors->has("lines.$i.unit_id")])>
                                                            @foreach ($variant->units as $option)
                                                                <option value="{{ $option->id }}">{{ $option->label() }}</option>
                                                            @endforeach
                                                        </select>
                                                    @endif
                                                    @error("lines.$i.unit_id") <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                                </td>
                                                <td><x-form.cell name="lines.{{ $i }}.quantity" label="Quantity" inputmode="decimal" :placeholder="$billItem ? 'max '.qty(\App\Support\Decimal::div($billItem->returnableQuantity(), $unit?->factor ?? 1)) : ''" live /></td>
                                                <td><x-form.cell name="lines.{{ $i }}.unit_cost" label="Cost each" inputmode="decimal" live /></td>
                                                <td class="text-end text-nowrap fw-semibold">{{ $lineTotal !== null ? money($lineTotal) : '' }}</td>
                                                <td class="pe-4 text-end">
                                                    @unless ($billItem)
                                                        <button type="button" class="btn btn-sm btn-light text-danger" wire:click="removeLine({{ $i }})" aria-label="Remove item" x-tooltip="'Remove'">
                                                            <i class="ri-close-line"></i>
                                                        </button>
                                                    @endunless
                                                </td>
                                            </tr>
                                        @endif
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-6">
                                                @if ($bill)
                                                    Everything on this bill has already gone back.
                                                @else
                                                    <i class="ri-barcode-line fs-3 d-block mb-2"></i>
                                                    Scan or search the items going back. Their cost starts at what you last paid this supplier.
                                                @endif
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xxl-4">
                <div class="card">
                    <div class="card-body vstack gap-4">
                        <div>
                            <label class="form-label" for="f-supplier">Supplier<span class="text-danger ms-1">*</span></label>
                            @if ($bill)
                                <div class="form-control-plaintext py-0 fw-semibold">{{ $supplier?->name }}</div>
                            @else
                                <div wire:ignore x-data="choices({ searchPlaceholderValue: 'Type to search…' })">
                                    <select id="f-supplier" wire:model.live="supplierId">
                                        <option value="">Choose…</option>
                                        @foreach ($suppliers as $option)
                                            <option value="{{ $option->id }}" @selected((string) $option->id === $supplierId)>{{ $option->name }}{{ $option->city ? ' — '.$option->city : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            @error('supplierId') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                        <x-form.date name="returnDate" label="Date" required />
                        <div class="hstack fs-5 fw-semibold border-top pt-3">
                            <span class="flex-grow-1">Return total</span>
                            <span>{{ money($total) }}</span>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body vstack gap-3">
                        <div>
                            <label class="form-label" for="f-refundNow">Refund received now</label>
                            <div class="input-group has-validation">
                                <span class="input-group-text">Rs.</span>
                                <input type="text" id="f-refundNow" inputmode="decimal" placeholder="0 (comes off what you owe)" wire:model.live.debounce.400ms="refundNow"
                                       @class(['form-control', 'is-invalid' => $errors->has('refundNow')])>
                                @error('refundNow') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        @if (is_numeric($refundNow) && \App\Support\Decimal::isPositive($refundNow))
                            <div class="row g-3">
                                <div class="col-7">
                                    <label class="form-label" for="f-paidVia">Received in</label>
                                    <select id="f-paidVia" wire:model="paidVia" @class(['form-select', 'is-invalid' => $errors->has('paidVia')])>
                                        @foreach ($options as $option)
                                            <option value="{{ $option['key'] }}">{{ $option['label'] }}</option>
                                        @endforeach
                                    </select>
                                    @error('paidVia') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-5"><x-form.input name="refundReference" label="Reference" maxlength="60" /></div>
                            </div>
                        @endif
                        @if ($supplier)
                            <div class="fs-13 hstack gap-2 border-top pt-3">
                                <span class="text-muted flex-grow-1">Afterwards, with {{ $supplier->name }}</span>
                                <x-party-balance :amount="$owedAfter" supplier />
                            </div>
                        @endif
                        <div>
                            <label class="form-label" for="f-note">Note</label>
                            <textarea id="f-note" rows="2" wire:model="note" maxlength="1000" placeholder="e.g. Damaged in transit; unsold at season end"
                                      @class(['form-control', 'is-invalid' => $errors->has('note')])></textarea>
                            @error('note') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>

                <div class="hstack gap-2 justify-content-end">
                    <a href="{{ $bill ? route('shop.purchases.show', $bill) : route('shop.purchase-returns.index') }}" wire:navigate class="btn btn-light">Cancel</a>
                    <button type="submit" class="btn btn-primary" @disabled(empty($lines)) wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading wire:target="save" class="spinner-border spinner-border-sm me-1" role="status"></span>
                        Save return
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
