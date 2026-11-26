<div>
    <x-page-header title="Class sets" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Class sets' => null]">
        <x-slot:actions>
            @if ($canManage)
                @if ($session)
                    <button type="button" class="btn btn-sm btn-light" wire:click="openCopy"><i class="ri-file-copy-2-line me-1"></i>Copy to another session</button>
                @endif
                <a href="{{ route('shop.class-sets.create', array_filter(['session' => $session?->id, 'school' => ctype_digit($schoolFilter) ? $schoolFilter : null, 'class' => $gradeFilter ?: null])) }}" wire:navigate class="btn btn-sm btn-primary">
                    <i class="ri-add-line me-1"></i>New class set
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="card-body hstack flex-wrap gap-3 py-3">
            <select class="form-select w-auto" wire:model.live="sessionFilter" aria-label="Academic session">
                @foreach ($sessions as $option)
                    <option value="{{ $option->id === $session?->id && $sessionFilter === '' ? '' : $option->id }}">
                        {{ $option->name }}{{ $option->is_current ? ' (current)' : '' }}
                    </option>
                @endforeach
            </select>
            <select class="form-select w-auto" wire:model.live="schoolFilter" aria-label="School">
                <option value="">All schools</option>
                <option value="any">Sets for any school</option>
                @foreach ($schools as $school)
                    <option value="{{ $school->id }}">{{ $school->name }}</option>
                @endforeach
            </select>
            <select class="form-select w-auto" wire:model.live="gradeFilter" aria-label="Class">
                <option value="">All classes</option>
                @foreach ($grades as $grade)
                    <option value="{{ $grade->id }}">{{ $grade->name }}</option>
                @endforeach
            </select>
            <span class="ms-auto fs-13 text-muted">{{ $sets->count() }} {{ Str::plural('set', $sets->count()) }}</span>
        </div>
    </div>

    @if (! $session)
        <div class="card"><div class="card-body text-center text-muted py-6">Add an academic session under Catalog setup first.</div></div>
    @else
        <div class="row g-4">
            @forelse ($sets as $set)
                @php
                    $required = $set->items->where('is_optional', false);
                    $short = $set->items->filter(fn ($item) => $item->variant->product->track_stock && (float) $item->variant->onHand() < (float) $item->quantity);
                @endphp
                <div class="col-md-6 col-xxl-4" wire:key="set-{{ $set->id }}">
                    <div @class(['card h-100 mb-0', 'opacity-75' => ! $set->is_active])>
                        <div class="card-header hstack gap-2">
                            <div class="flex-grow-1 text-truncate">
                                <h6 class="mb-0 fw-semibold">{{ $set->title() }}</h6>
                                <span class="fs-12 text-muted">{{ $set->schoolName() }}</span>
                            </div>
                            @unless ($set->is_active) <span class="badge bg-secondary-subtle text-secondary">Off</span> @endunless
                        </div>
                        <div class="card-body py-3">
                            <ul class="list-unstyled fs-13 mb-0">
                                @foreach ($set->items->take(6) as $item)
                                    <li class="hstack gap-2 py-1">
                                        <span class="text-muted">{{ qty($item->quantity) }}×</span>
                                        <span class="flex-grow-1 text-truncate">{{ $item->variant->product->name }}@if ($item->variant->label() !== '') — {{ $item->variant->label() }}@endif</span>
                                        @if ($item->is_optional) <span class="badge bg-light text-muted">optional</span> @endif
                                    </li>
                                @endforeach
                                @if ($set->items->count() > 6)
                                    <li class="text-muted py-1">and {{ $set->items->count() - 6 }} more…</li>
                                @endif
                            </ul>
                        </div>
                        <div class="card-footer hstack flex-wrap gap-2">
                            <div class="flex-grow-1">
                                <span class="fw-semibold">{{ money($set->total()) }}</span>
                                <span class="fs-12 text-muted">{{ $required->count() }} {{ Str::plural('item', $required->count()) }}@if ($set->items->count() > $required->count()) + {{ $set->items->count() - $required->count() }} optional @endif</span>
                                @if ($short->isNotEmpty())
                                    <div class="fs-12 text-warning"><i class="ri-error-warning-line"></i> {{ $short->count() }} {{ Str::plural('item', $short->count()) }} short of stock</div>
                                @endif
                            </div>
                            @if ($canManage)
                                <a href="{{ route('shop.class-sets.edit', $set) }}" wire:navigate class="btn btn-sm btn-light" x-tooltip="'Edit'" aria-label="Edit"><i class="ri-pencil-line"></i></a>
                                <button type="button" class="btn btn-sm btn-light" wire:click="toggleActive({{ $set->id }})" x-tooltip="@js($set->is_active ? 'Hide at the till' : 'Show at the till')" aria-label="Toggle">
                                    <i class="{{ $set->is_active ? 'ri-eye-off-line' : 'ri-eye-line' }}"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-light text-danger" x-tooltip="'Delete'" aria-label="Delete"
                                        x-on:click="BookDepot.confirm({ title: @js('Delete '.$set->title().'?'), text: @js($set->schoolName().', '.$session->name.'. Items and stock aren’t affected.'), confirmText: 'Delete' }).then(ok => ok && $wire.delete({{ $set->id }}))">
                                    <i class="ri-delete-bin-line"></i>
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="card">
                        <div class="card-body text-center py-8">
                            <h5 class="fw-semibold">No class sets in {{ $session->name }}{{ $schoolFilter !== '' || $gradeFilter !== '' ? ' match these filters' : ' yet' }}</h5>
                            <p class="text-muted mb-0">A class set is a school’s booklist for one class. At the till, selling it adds every item at once.</p>
                        </div>
                    </div>
                </div>
            @endforelse
        </div>
    @endif

    @if ($showCopy)
        <x-modal title="Copy class sets to another session" close="closeCopy">
            <form wire:submit="copy" novalidate>
                <div class="modal-body vstack gap-4">
                    <p class="text-muted fs-13 mb-0">Every active set is copied with its items, ready to edit for the new year. Sets already in the target session are skipped, and archived items are left out. The original sets stay as history.</p>
                    <div>
                        <label class="form-label" for="f-copyFrom">Copy from</label>
                        <select id="f-copyFrom" wire:model="copyFrom" @class(['form-select', 'is-invalid' => $errors->has('copyFrom')])>
                            @foreach ($sessions as $option)
                                <option value="{{ $option->id }}">{{ $option->name }}</option>
                            @endforeach
                        </select>
                        @error('copyFrom') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="form-label" for="f-copyTo">Copy into</label>
                        <select id="f-copyTo" wire:model.live="copyTo" @class(['form-select', 'is-invalid' => $errors->has('copyTo')])>
                            <option value="new">A new session…</option>
                            @foreach ($sessions as $option)
                                <option value="{{ $option->id }}">{{ $option->name }}</option>
                            @endforeach
                        </select>
                        @error('copyTo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    @if ($copyTo === 'new')
                        <x-form.input name="newSessionName" label="New session name" required maxlength="20" hint="e.g. 2027–28. Its dates follow the session you copy from, one year later." />
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" wire:click="closeCopy">Cancel</button>
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="copy">Copy sets</button>
                </div>
            </form>
        </x-modal>
    @endif
</div>
