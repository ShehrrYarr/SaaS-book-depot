<div>
    <x-page-header :title="$selectedReason?->isWriteOff() ? 'Write off stock' : 'New stock adjustment'"
                   :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Adjustments' => route('shop.adjustments.index'), 'New' => null]" />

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
                                        <th scope="col" style="width: 9rem">Counted in</th>
                                        <th scope="col" style="width: 7rem">Quantity</th>
                                        @if ($isIncrease && $canSeeCost) <th scope="col" style="width: 8rem">Cost each</th> @endif
                                        <th scope="col" class="text-end" style="width: 8rem">Stock now → after</th>
                                        <th scope="col" style="width: 12rem">Note</th>
                                        <th scope="col" class="pe-4"><span class="visually-hidden">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php
                                        $running = [];
                                    @endphp
                                    @forelse ($lines as $i => $line)
                                        @php
                                            $variant = $variants[$line['variant_id']] ?? null;
                                            $unit = $variant?->units->firstWhere('id', (int) $line['unit_id']);
                                            // Two lines for one item (say pieces and dozens) add up.
                                            $now = $variant ? ($running[$variant->id] ?? (float) $variant->onHand()) : 0;
                                            $change = is_numeric($line['quantity']) && $unit ? (float) $line['quantity'] * (float) $unit->factor : 0;
                                            $after = $isIncrease ? $now + $change : $now - $change;
                                            if ($variant) {
                                                $running[$variant->id] = $after;
                                            }
                                        @endphp
                                        @if ($variant)
                                            <tr wire:key="line-{{ $line['key'] }}">
                                                <td class="ps-4">
                                                    <span class="fw-semibold">{{ $variant->product->name }}</span>
                                                    @if ($variant->label() !== '') <span class="text-muted">— {{ $variant->label() }}</span> @endif
                                                    <div class="fs-12 text-muted font-monospace">{{ $variant->sku }}</div>
                                                </td>
                                                <td>
                                                    <select wire:model.live="lines.{{ $i }}.unit_id" aria-label="Counted in"
                                                            @class(['form-select form-select-sm', 'is-invalid' => $errors->has("lines.$i.unit_id")])>
                                                        @foreach ($variant->units as $option)
                                                            <option value="{{ $option->id }}">{{ $option->label() }}</option>
                                                        @endforeach
                                                    </select>
                                                    @error("lines.$i.unit_id") <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                </td>
                                                <td><x-form.cell name="lines.{{ $i }}.quantity" label="Quantity" inputmode="decimal" live /></td>
                                                @if ($isIncrease && $canSeeCost)
                                                    <td><x-form.cell name="lines.{{ $i }}.unit_cost" label="Cost each" inputmode="decimal" /></td>
                                                @endif
                                                <td class="text-end text-nowrap fs-13">
                                                    {{ qty($now) }} → <span @class(['fw-semibold', 'text-danger' => $after < 0])>{{ qty($after) }}</span>
                                                    <span class="text-muted fs-12">{{ $variant->product->baseUnit->short_name }}</span>
                                                </td>
                                                <td><x-form.cell name="lines.{{ $i }}.note" label="Note" maxlength="255" placeholder="Optional" /></td>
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
                                                Scan items or search above. Scanning the same item again adds one more.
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
                            <label class="form-label">Stock is</label>
                            <div class="btn-group w-100" role="group" aria-label="Add or remove stock">
                                <input type="radio" class="btn-check" id="direction-in" value="in" wire:model.live="direction">
                                <label class="btn btn-outline-success" for="direction-in"><i class="ri-add-line me-1"></i>Added</label>
                                <input type="radio" class="btn-check" id="direction-out" value="out" wire:model.live="direction">
                                <label class="btn btn-outline-danger" for="direction-out"><i class="ri-subtract-line me-1"></i>Removed</label>
                            </div>
                        </div>
                        <div>
                            <label class="form-label" for="f-reason">Reason</label>
                            <select id="f-reason" wire:model.live="reason" @class(['form-select', 'is-invalid' => $errors->has('reason')])>
                                @foreach ($reasons as $option)
                                    <option value="{{ $option->value }}">{{ $option->label() }}</option>
                                @endforeach
                            </select>
                            @error('reason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            @if ($selectedReason?->isWriteOff())
                                <div class="form-text text-danger">A write-off: its cost counts as a loss in the reports.</div>
                            @elseif ($isIncrease && $canSeeCost)
                                <div class="form-text">Added stock updates each item’s average cost.</div>
                            @endif
                        </div>
                        <div>
                            <label class="form-label" for="f-note">Note</label>
                            <textarea id="f-note" rows="2" wire:model="note" maxlength="1000" placeholder="e.g. Rain damage in the store room"
                                      @class(['form-control', 'is-invalid' => $errors->has('note')])></textarea>
                            @error('note') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
                <div class="hstack gap-2 justify-content-end">
                    <a href="{{ route('shop.adjustments.index') }}" wire:navigate class="btn btn-light">Cancel</a>
                    <button type="submit" class="btn btn-primary" @disabled(empty($lines)) wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading wire:target="save" class="spinner-border spinner-border-sm me-1" role="status"></span>
                        Save {{ count($lines) }} {{ Str::plural('item', count($lines)) }}
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
