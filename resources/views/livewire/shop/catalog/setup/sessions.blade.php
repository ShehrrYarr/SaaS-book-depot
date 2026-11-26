<div>
    <div class="card">
        <div class="card-header hstack gap-3">
            <p class="text-muted fs-13 mb-0 flex-grow-1">Class sets belong to a session. Before a new year starts, add its session and copy last year’s sets into it from the Class sets page.</p>
            <button type="button" class="btn btn-sm btn-primary" wire:click="create"><i class="ri-add-line me-1"></i>Add session</button>
        </div>
        <div class="card-body p-0">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-4">Session</th>
                        <th scope="col">Dates</th>
                        <th scope="col" class="text-end">Class sets</th>
                        <th scope="col" class="text-end pe-4"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sessions as $session)
                        <tr wire:key="session-{{ $session->id }}">
                            <td class="ps-4 fw-semibold">
                                {{ $session->name }}
                                @if ($session->is_current) <span class="badge bg-success-subtle text-success ms-1">Current</span> @endif
                            </td>
                            <td class="fs-13 text-muted">
                                @if ($session->starts_on || $session->ends_on)
                                    {{ $session->starts_on?->format('j M Y') ?? '?' }} – {{ $session->ends_on?->format('j M Y') ?? '?' }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="text-end">{{ $session->class_sets_count }}</td>
                            <td class="text-end pe-4 text-nowrap">
                                @unless ($session->is_current)
                                    <button type="button" class="btn btn-sm btn-light" wire:click="makeCurrent({{ $session->id }})">Make current</button>
                                @endunless
                                <button type="button" class="btn btn-sm btn-light" wire:click="edit({{ $session->id }})" x-tooltip="'Edit'" aria-label="Edit"><i class="ri-pencil-line"></i></button>
                                <button type="button" class="btn btn-sm btn-light text-danger" aria-label="Delete" x-tooltip="'Delete'"
                                        x-on:click="BookDepot.confirm({ title: @js("Delete session {$session->name}?"), confirmText: 'Delete' }).then(ok => ok && $wire.delete({{ $session->id }}))">
                                    <i class="ri-delete-bin-line"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-5">No sessions yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($showForm)
        <x-modal :title="$editingId ? 'Edit session' : 'Add session'" close="closeForm">
            <form wire:submit="save" novalidate>
                <div class="modal-body vstack gap-4">
                    <x-form.input name="name" label="Name" required maxlength="20" hint="e.g. 2027–28" />
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="f-startsOn">Starts</label>
                            <div wire:ignore x-data="datePicker()">
                                <input type="text" id="f-startsOn" class="form-control" placeholder="dd/mm/yyyy" autocomplete="off" wire:model="startsOn">
                            </div>
                            @error('startsOn') <div class="text-danger fs-12 mt-1">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="f-endsOn">Ends</label>
                            <div wire:ignore x-data="datePicker()">
                                <input type="text" id="f-endsOn" class="form-control" placeholder="dd/mm/yyyy" autocomplete="off" wire:model="endsOn">
                            </div>
                            @error('endsOn') <div class="text-danger fs-12 mt-1">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" wire:click="closeForm">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>
        </x-modal>
    @endif
</div>
