<div>
    <x-page-header title="New purchase bill" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Purchase bills' => route('shop.purchases.index'), 'New' => null]" />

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
                                        <th scope="col" style="width: 9rem">Bought in</th>
                                        <th scope="col" style="width: 6.5rem">Quantity</th>
                                        <th scope="col" style="width: 8rem">Cost each</th>
                                        <th scope="col" style="width: 5.5rem">Disc. %</th>
                                        <th scope="col" class="text-end" style="width: 8rem">Total</th>
                                        <th scope="col" class="pe-4"><span class="visually-hidden">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($lines as $i => $line)
                                        @php
                                            $variant = $variants[$line['variant_id']] ?? null;
                                            $unit = $variant?->units->firstWhere('id', (int) $line['unit_id']);
                                        @endphp
                                        @if ($variant)
                                            <tr wire:key="line-{{ $line['key'] }}">
                                                <td class="ps-4">
                                                    <span class="fw-semibold">{{ $variant->product->name }}</span>
                                                    @if ($variant->label() !== '') <span class="text-muted">— {{ $variant->label() }}</span> @endif
                                                    <div class="fs-12 text-muted">
                                                        <span class="font-monospace">{{ $variant->sku }}</span>
                                                        · {{ qty($variant->onHand()) }} {{ $variant->product->baseUnit->short_name }} in stock
                                                        @if ($unit) · sells at {{ money($unit->retail_price) }} @endif
                                                    </div>
                                                </td>
                                                <td>
                                                    <select wire:model.live="lines.{{ $i }}.unit_id" aria-label="Bought in"
                                                            @class(['form-select form-select-sm', 'is-invalid' => $errors->has("lines.$i.unit_id")])>
                                                        @foreach ($variant->units as $option)
                                                            <option value="{{ $option->id }}">{{ $option->label() }}</option>
                                                        @endforeach
                                                    </select>
                                                    @error("lines.$i.unit_id") <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                </td>
                                                <td><x-form.cell name="lines.{{ $i }}.quantity" label="Quantity" inputmode="decimal" live /></td>
                                                <td><x-form.cell name="lines.{{ $i }}.unit_cost" label="Cost each" inputmode="decimal" live /></td>
                                                <td><x-form.cell name="lines.{{ $i }}.discount_percent" label="Discount %" inputmode="decimal" placeholder="0" live /></td>
                                                <td class="text-end text-nowrap fw-semibold">{{ money($totals['lines'][$i]['line_total'] ?? 0) }}</td>
                                                <td class="pe-4 text-end">
                                                    <button type="button" class="btn btn-sm btn-light text-danger" wire:click="removeLine({{ $i }})" aria-label="Remove item" x-tooltip="'Remove'">
                                                        <i class="ri-close-line"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endif
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-muted py-6">
                                                <i class="ri-barcode-line fs-3 d-block mb-2"></i>
                                                Scan or search the items on the supplier’s bill. Scanning an item again adds one more.
                                                <div class="fs-12 mt-1">Only items that track stock can be bought on a bill; record other costs as expenses.</div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <label class="form-label" for="f-note">Note</label>
                        <textarea id="f-note" rows="2" wire:model="note" maxlength="1000" @class(['form-control', 'is-invalid' => $errors->has('note')])></textarea>
                        @error('note') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            <div class="col-xxl-4">
                <div class="card">
                    <div class="card-body vstack gap-4">
                        <div>
                            <div class="hstack mb-2">
                                <label class="form-label mb-0 flex-grow-1" for="f-supplier">Supplier<span class="text-danger ms-1">*</span></label>
                                <button type="button" class="btn btn-link btn-sm p-0" wire:click="openSupplierForm">New supplier</button>
                            </div>
                            <div wire:key="supplier-select-{{ $suppliers->count() }}" wire:ignore x-data="choices({ searchPlaceholderValue: 'Type to search…' })">
                                <select id="f-supplier" wire:model.live="supplierId">
                                    <option value="">Choose…</option>
                                    @foreach ($suppliers as $option)
                                        <option value="{{ $option->id }}" @selected((string) $option->id === $supplierId)>{{ $option->name }}{{ $option->city ? ' — '.$option->city : '' }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @error('supplierId') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                        <div class="row g-3">
                            <div class="col-6"><x-form.input name="supplierInvoiceNo" label="Their bill no." maxlength="60" /></div>
                            <div class="col-6"><x-form.date name="billDate" label="Bill date" required /></div>
                        </div>

                        <dl class="row mb-0 fs-13 align-items-center gy-2">
                            <dt class="col-6 text-muted fw-normal">Items ({{ count($lines) }})</dt>
                            <dd class="col-6 text-end mb-0">{{ money($totals['subtotal']) }}</dd>
                            <dt class="col-6 text-muted fw-normal"><label for="f-discount" class="mb-0">Bill discount</label></dt>
                            <dd class="col-6 mb-0"><x-form.cell name="discount" id="f-discount" label="Bill discount" inputmode="decimal" placeholder="0" class="text-end" live /></dd>
                            <dt class="col-6 text-muted fw-normal"><label for="f-otherCharges" class="mb-0">Freight &amp; other charges</label></dt>
                            <dd class="col-6 mb-0"><x-form.cell name="otherCharges" id="f-otherCharges" label="Freight and other charges" inputmode="decimal" placeholder="0" class="text-end" live /></dd>
                            <dt class="col-6 fw-semibold border-top pt-2">Bill total</dt>
                            <dd class="col-6 text-end fw-semibold fs-5 border-top pt-2 mb-0">{{ money($totals['total']) }}</dd>
                        </dl>
                        <div class="form-text mt-n3">The discount and charges are spread over the items’ costs.</div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body vstack gap-3">
                        <div>
                            <div class="hstack mb-2">
                                <label class="form-label mb-0 flex-grow-1" for="f-paidNow">Paid now</label>
                                <button type="button" class="btn btn-link btn-sm p-0" wire:click="payInFull" @disabled(! \App\Support\Decimal::isPositive($totals['total']))>Pay in full</button>
                            </div>
                            <div class="input-group has-validation">
                                <span class="input-group-text">Rs.</span>
                                <input type="text" id="f-paidNow" inputmode="decimal" placeholder="0 (on credit)" wire:model.live.debounce.400ms="paidNow"
                                       @class(['form-control', 'is-invalid' => $errors->has('paidNow')])>
                                @error('paidNow') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        @if (is_numeric($paidNow) && \App\Support\Decimal::isPositive($paidNow))
                            <div class="row g-3">
                                <div class="col-7">
                                    <label class="form-label" for="f-paidVia">Paid from</label>
                                    <select id="f-paidVia" wire:model="paidVia" @class(['form-select', 'is-invalid' => $errors->has('paidVia')])>
                                        @foreach ($options as $option)
                                            <option value="{{ $option['key'] }}">{{ $option['label'] }}</option>
                                        @endforeach
                                    </select>
                                    @error('paidVia') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-5"><x-form.input name="paymentReference" label="Reference" maxlength="60" /></div>
                            </div>
                        @endif
                        @if ($supplier)
                            <div class="fs-13 hstack gap-2 border-top pt-3">
                                <span class="text-muted flex-grow-1">You’ll owe {{ $supplier->name }}</span>
                                <x-party-balance :amount="$owedAfter" supplier />
                            </div>
                        @endif
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="f-updateCostPrices" wire:model="updateCostPrices">
                            <label class="form-check-label" for="f-updateCostPrices">Update the items’ cost prices to these costs</label>
                        </div>
                    </div>
                </div>

                <div class="hstack gap-2 justify-content-end">
                    <a href="{{ route('shop.purchases.index') }}" wire:navigate class="btn btn-light">Cancel</a>
                    <button type="submit" class="btn btn-primary" @disabled(empty($lines)) wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading wire:target="save" class="spinner-border spinner-border-sm me-1" role="status"></span>
                        Save bill
                    </button>
                </div>
            </div>
        </div>
    </form>

    @include('livewire.shop.suppliers.partials.form-modal')
</div>
