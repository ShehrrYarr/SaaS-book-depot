<div>
    <x-page-header title="Forms & widgets" :breadcrumbs="['Playground' => route('dev.playground'), 'Forms & widgets' => null]" />

    @include('livewire.dev.playground.partials.spa-stats')

    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Inputs bound to Livewire</h5>
                </div>
                <div class="card-body">
                    <form wire:submit="save" class="vstack gap-5" novalidate>
                        <div>
                            <label class="form-label" for="pg-category">Category <span class="text-muted fs-12">(Choices.js)</span></label>
                            <div wire:ignore x-data="choices({ placeholderValue: 'Choose a category' })">
                                <select id="pg-category" wire:model.live="category">
                                    <option value="">Choose a category</option>
                                    @foreach ($categoryOptions as $option)
                                        <option value="{{ $option }}">{{ $option }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @error('category') <div class="text-danger fs-12 mt-1">{{ $message }}</div> @enderror
                            <div class="form-text">Server sees: <code data-testid="category-value">{{ $category !== '' ? $category : '—' }}</code></div>
                        </div>

                        <div>
                            <label class="form-label" for="pg-classes">Classes <span class="text-muted fs-12">(multiple)</span></label>
                            <div wire:ignore x-data="choices({ removeItemButton: true, placeholderValue: 'Add classes' })">
                                <select id="pg-classes" multiple wire:model.live="classes">
                                    @foreach ($classOptions as $option)
                                        <option value="{{ $option }}">{{ $option }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-text">Server sees: <code>{{ $classes ? implode(', ', $classes) : '—' }}</code></div>
                        </div>

                        <div>
                            <label class="form-label" for="pg-date">Delivery date <span class="text-muted fs-12">(Air Datepicker)</span></label>
                            <div wire:ignore x-data="datePicker()">
                                <input type="text" id="pg-date" class="form-control" placeholder="dd/mm/yyyy" autocomplete="off" wire:model.live="date">
                            </div>
                            @error('date') <div class="text-danger fs-12 mt-1">{{ $message }}</div> @enderror
                            <div class="form-text">Server sees: <code>{{ $date !== '' ? $date : '—' }}</code></div>
                        </div>

                        <div class="hstack flex-wrap gap-2">
                            <button type="submit" class="btn btn-primary">
                                <span wire:loading wire:target="save" class="spinner-border spinner-border-sm me-1" role="status"></span>
                                Save
                            </button>
                            <button type="button" class="btn btn-outline-danger"
                                    x-on:click="Swal.fire({
                                        title: 'Delete this entry?',
                                        text: 'Nothing is really deleted here: this checks the confirmation flow.',
                                        icon: 'warning',
                                        showCancelButton: true,
                                        confirmButtonText: 'Yes, delete',
                                        cancelButtonText: 'Cancel',
                                    }).then((result) => { if (result.isConfirmed) $wire.confirmDelete() })">
                                Delete with confirmation
                            </button>
                        </div>

                        @if ($status)
                            <div class="alert alert-success mb-0" role="status">{{ $status }}</div>
                        @endif
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Modal and navigation</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted">
                        Open the modal, then follow the link inside it. The next page should start clean, with no dark
                        backdrop left behind and scrolling still working.
                    </p>
                    <button type="button" class="btn btn-light" data-bs-toggle="modal" data-bs-target="#pg-modal">Open modal</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="pg-modal" tabindex="-1" aria-labelledby="pg-modal-title" aria-hidden="true" wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="pg-modal-title">Playground modal</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-4">Follow this link while the modal is open:</p>
                    <a href="{{ route('dev.playground.table') }}" wire:navigate class="btn btn-primary">Go to the table page</a>
                </div>
            </div>
        </div>
    </div>
</div>
