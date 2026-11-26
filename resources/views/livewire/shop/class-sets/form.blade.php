<div>
    <x-page-header :title="$classSet ? 'Edit class set' : 'New class set'"
                   :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Class sets' => route('shop.class-sets.index'), ($classSet ? 'Edit' : 'New') => null]" />

    {{-- Enter in a field never saves the whole form: scanners send Enter after every barcode. --}}
    <form wire:submit="save" novalidate x-data x-on:keydown.enter="$event.target.matches('input') && $event.preventDefault()">
        <div class="row g-4">
            <div class="col-xxl-8">
                <div class="card">
                    <div class="card-header">
                        <x-item-picker placeholder="Scan or search the books and stationery on the booklist" />
                        @error('items') <div class="text-danger fs-13 mt-2">{{ $message }}</div> @enderror
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light">
                                    <tr class="fs-13">
                                        <th scope="col" class="ps-4">Item</th>
                                        <th scope="col" style="width: 6.5rem">Quantity</th>
                                        <th scope="col" class="text-center">Optional</th>
                                        <th scope="col" class="text-end">Price</th>
                                        <th scope="col" class="text-end">In stock</th>
                                        <th scope="col" class="pe-4"><span class="visually-hidden">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($items as $i => $item)
                                        @php($variant = $variants[$item['variant_id']] ?? null)
                                        @if ($variant)
                                            @php($price = $variant->baseUnit?->retail_price ?? 0)
                                            @php($onHand = $variant->onHand())
                                            <tr wire:key="item-{{ $item['key'] }}" @class(['text-muted' => $item['is_optional']])>
                                                <td class="ps-4">
                                                    <span class="fw-semibold">{{ $variant->product->name }}</span>
                                                    @if ($variant->label() !== '') <span class="text-muted">— {{ $variant->label() }}</span> @endif
                                                    @unless ($variant->is_active && $variant->product->is_active)
                                                        <span class="badge bg-secondary-subtle text-secondary ms-1">Archived</span>
                                                    @endunless
                                                    <div class="fs-12 text-muted">{{ money($price) }} each</div>
                                                </td>
                                                <td><x-form.cell name="items.{{ $i }}.quantity" label="Quantity" inputmode="decimal" live /></td>
                                                <td class="text-center">
                                                    <div class="form-check form-switch d-inline-block mb-0" x-tooltip="'Starts unticked at the till'">
                                                        <input class="form-check-input" type="checkbox" role="switch" aria-label="Optional" wire:model.live="items.{{ $i }}.is_optional">
                                                    </div>
                                                </td>
                                                <td class="text-end text-nowrap">{{ is_numeric($item['quantity']) ? money(\App\Support\Decimal::mul($item['quantity'], $price)) : '—' }}</td>
                                                <td class="text-end text-nowrap">
                                                    @if ($variant->product->track_stock)
                                                        <span @class(['text-danger fw-semibold' => is_numeric($item['quantity']) && (float) $onHand < (float) $item['quantity']])>{{ qty($onHand) }}</span>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                                <td class="pe-4 text-end text-nowrap">
                                                    <div class="btn-group btn-group-sm">
                                                        <button type="button" class="btn btn-light" wire:click="moveItem({{ $i }}, 'up')" @disabled($loop->first) aria-label="Move up"><i class="ri-arrow-up-line"></i></button>
                                                        <button type="button" class="btn btn-light" wire:click="moveItem({{ $i }}, 'down')" @disabled($loop->last) aria-label="Move down"><i class="ri-arrow-down-line"></i></button>
                                                    </div>
                                                    <button type="button" class="btn btn-sm btn-light text-danger" wire:click="removeItem({{ $i }})" aria-label="Remove" x-tooltip="'Remove'"><i class="ri-close-line"></i></button>
                                                </td>
                                            </tr>
                                        @endif
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-6">
                                                <i class="ri-git-repository-line fs-3 d-block mb-2"></i>
                                                Add the items on this class’s booklist. Scanning an item again adds one more.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                @if ($items)
                                    <tfoot>
                                        <tr class="fw-semibold">
                                            <td colspan="3" class="ps-4">Set price (retail)</td>
                                            <td class="text-end">{{ money($requiredTotal) }}</td>
                                            <td colspan="2" class="fs-12 text-muted fw-normal ps-3">
                                                @if (\App\Support\Decimal::cmp($fullTotal, $requiredTotal) !== 0) {{ money($fullTotal) }} with optional items @endif
                                            </td>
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
                    <div class="card-body vstack gap-4">
                        <div>
                            <label class="form-label" for="f-academic_session_id">Session<span class="text-danger ms-1">*</span></label>
                            <select id="f-academic_session_id" wire:model="academic_session_id" @class(['form-select', 'is-invalid' => $errors->has('academic_session_id')])>
                                <option value="">Choose</option>
                                @foreach ($sessions as $option)
                                    <option value="{{ $option->id }}">{{ $option->name }}{{ $option->is_current ? ' (current)' : '' }}</option>
                                @endforeach
                            </select>
                            @error('academic_session_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="f-school_id">School</label>
                            <select id="f-school_id" wire:model="school_id" @class(['form-select', 'is-invalid' => $errors->has('school_id')])>
                                <option value="">Any school (general set)</option>
                                @foreach ($schools as $school)
                                    <option value="{{ $school->id }}">{{ $school->name }}</option>
                                @endforeach
                            </select>
                            @error('school_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            @can('customers.manage')
                                <div class="form-text">Missing a school? <a href="{{ route('shop.schools.index') }}" wire:navigate>Add it under Schools</a>.</div>
                            @endcan
                        </div>
                        <div>
                            <label class="form-label" for="f-grade_id">Class<span class="text-danger ms-1">*</span></label>
                            <select id="f-grade_id" wire:model="grade_id" @class(['form-select', 'is-invalid' => $errors->has('grade_id')])>
                                <option value="">Choose</option>
                                @foreach ($grades as $grade)
                                    <option value="{{ $grade->id }}">{{ $grade->name }}</option>
                                @endforeach
                            </select>
                            @error('grade_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <x-form.input name="label" label="Label" maxlength="60" hint="Only if the class has more than one set, e.g. Science group or Girls." />
                        <div>
                            <label class="form-label" for="f-notes">Notes</label>
                            <textarea id="f-notes" rows="2" wire:model="notes" maxlength="1000" @class(['form-control', 'is-invalid' => $errors->has('notes')])></textarea>
                            @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="f-is_active" wire:model="is_active">
                            <label class="form-check-label" for="f-is_active">Show at the till</label>
                        </div>
                    </div>
                </div>
                <div class="hstack gap-2 justify-content-end">
                    <a href="{{ route('shop.class-sets.index') }}" wire:navigate class="btn btn-light">Cancel</a>
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading wire:target="save" class="spinner-border spinner-border-sm me-1" role="status"></span>
                        Save class set
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
