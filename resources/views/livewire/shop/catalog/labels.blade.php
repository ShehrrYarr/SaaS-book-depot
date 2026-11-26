<div>
    <x-page-header title="Print labels" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Products' => route('shop.products.index'), 'Print labels' => null]" />

    <div class="row g-4">
        <div class="col-xxl-8">
            <div class="card">
                <div class="card-header">
                    <x-item-picker placeholder="Scan or search items to print labels for" />
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr class="fs-13">
                                    <th scope="col" class="ps-4">Item</th>
                                    <th scope="col">Label for</th>
                                    <th scope="col">Barcode</th>
                                    <th scope="col" class="text-end">Price</th>
                                    <th scope="col" style="width: 7rem">Copies</th>
                                    <th scope="col" class="pe-4"><span class="visually-hidden">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($rows as $i => $row)
                                    @php($unit = $units[$row['unit_id']] ?? null)
                                    @if ($unit)
                                        <tr wire:key="label-{{ $row['key'] }}">
                                            <td class="ps-4">
                                                <span class="fw-semibold">{{ $unit->variant->product->name }}</span>
                                                @if ($unit->variant->label() !== '') <span class="text-muted">— {{ $unit->variant->label() }}</span> @endif
                                                <div class="fs-12 text-muted">{{ qty($unit->variant->onHand()) }} in stock</div>
                                            </td>
                                            <td class="fs-13">{{ $unit->label() }}</td>
                                            <td class="font-monospace fs-13">{{ $unit->barcode ?? '—' }}</td>
                                            <td class="text-end">{{ money($unit->priceFor(\App\Enums\PriceLevel::tryFrom($level) ?? \App\Enums\PriceLevel::Retail)) }}</td>
                                            <td><x-form.cell name="rows.{{ $i }}.copies" label="Copies" inputmode="numeric" live /></td>
                                            <td class="pe-4 text-end">
                                                <button type="button" class="btn btn-sm btn-light text-danger" wire:click="removeRow({{ $i }})" aria-label="Remove" x-tooltip="'Remove'">
                                                    <i class="ri-close-line"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @endif
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-6">
                                            <i class="ri-barcode-box-line fs-3 d-block mb-2"></i>
                                            Scan or search the items you want labels for. Scanning one again adds a copy.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if ($rows)
                    <div class="card-footer hstack flex-wrap gap-2">
                        <button type="button" class="btn btn-sm btn-light" wire:click="copiesFromStock"><i class="ri-stack-line me-1"></i>One label per item in stock</button>
                        <button type="button" class="btn btn-sm btn-light text-danger" wire:click="clearAll">Clear list</button>
                    </div>
                @endif
            </div>
        </div>

        <div class="col-xxl-4">
            <div class="card">
                <div class="card-body vstack gap-4">
                    <div>
                        <label class="form-label" for="f-layout">Label size</label>
                        <select id="f-layout" class="form-select" wire:model.live="layout">
                            @foreach ($layouts as $key => $option)
                                <option value="{{ $key }}">{{ $option['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="f-level">Price shown</label>
                        <select id="f-level" class="form-select" wire:model.live="level">
                            @foreach ($levels as $option)
                                <option value="{{ $option->value }}">{{ $option->label() }} price</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="vstack gap-2">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="f-showPrice" wire:model.live="showPrice">
                            <label class="form-check-label" for="f-showPrice">Print the price</label>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="f-showShop" wire:model.live="showShop">
                            <label class="form-check-label" for="f-showShop">Print the shop name</label>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="f-showSku" wire:model.live="showSku">
                            <label class="form-check-label" for="f-showSku">Print the SKU</label>
                        </div>
                    </div>
                    <div class="border-top pt-3">
                        <div class="fs-13 text-muted mb-3">
                            {{ $total }} {{ Str::plural('label', $total) }}@if ($sheets) on {{ $sheets }} {{ Str::plural('sheet', $sheets) }}@endif.
                        </div>
                        @if ($printUrl)
                            <a href="{{ $printUrl }}" target="_blank" rel="noopener" class="btn btn-primary w-100">
                                <i class="ri-printer-line me-1"></i>Open labels to print
                            </a>
                        @else
                            <button type="button" class="btn btn-primary w-100" disabled><i class="ri-printer-line me-1"></i>Open labels to print</button>
                        @endif
                        <div class="form-text">Opens in a new tab. In the print dialog set margins to “None” and scale to 100%.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
