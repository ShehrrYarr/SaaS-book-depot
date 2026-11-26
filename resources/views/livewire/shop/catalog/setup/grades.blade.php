<div class="card">
    <div class="card-header">
        <form wire:submit="add" class="hstack gap-2" style="max-width: 30rem" novalidate>
            <div class="flex-grow-1">
                <input type="text" wire:model="newName" placeholder="Add a class, e.g. O Level 1" aria-label="New class" maxlength="40"
                       @class(['form-control', 'is-invalid' => $errors->has('newName')])>
                @error('newName') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <button type="submit" class="btn btn-primary align-self-start">Add</button>
        </form>
    </div>
    <div class="card-body p-0">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col" class="ps-4">Class</th>
                    <th scope="col" class="text-end">Items</th>
                    <th scope="col" class="text-end">Class sets</th>
                    <th scope="col" class="text-end pe-4"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($grades as $grade)
                    <tr wire:key="grade-{{ $grade->id }}">
                        <td class="ps-4">
                            @if ($editingId === $grade->id)
                                <form wire:submit="saveEdit" class="hstack gap-2" novalidate>
                                    <div class="flex-grow-1">
                                        <input type="text" wire:model="editingName" aria-label="Class name" maxlength="40" x-init="$el.focus()" x-on:keydown.escape="$wire.cancelEdit()"
                                               @class(['form-control form-control-sm', 'is-invalid' => $errors->has('editingName')])>
                                        @error('editingName') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-primary align-self-start">Save</button>
                                    <button type="button" class="btn btn-sm btn-light align-self-start" wire:click="cancelEdit">Cancel</button>
                                </form>
                            @else
                                {{ $grade->name }}
                            @endif
                        </td>
                        <td class="text-end">{{ $productCounts[$grade->id] ?? 0 }}</td>
                        <td class="text-end">{{ $setCounts[$grade->id] ?? 0 }}</td>
                        <td class="text-end pe-4 text-nowrap">
                            @if ($editingId !== $grade->id)
                                <div class="btn-group btn-group-sm me-1">
                                    <button type="button" class="btn btn-light" wire:click="move({{ $grade->id }}, 'up')" @disabled($loop->first) aria-label="Move up"><i class="ri-arrow-up-line"></i></button>
                                    <button type="button" class="btn btn-light" wire:click="move({{ $grade->id }}, 'down')" @disabled($loop->last) aria-label="Move down"><i class="ri-arrow-down-line"></i></button>
                                </div>
                                <button type="button" class="btn btn-sm btn-light" wire:click="startEdit({{ $grade->id }})" x-tooltip="'Rename'" aria-label="Rename"><i class="ri-pencil-line"></i></button>
                                <button type="button" class="btn btn-sm btn-light text-danger" aria-label="Delete" x-tooltip="'Delete'"
                                        x-on:click="BookDepot.confirm({ title: @js("Delete {$grade->name}?"), confirmText: 'Delete' }).then(ok => ok && $wire.delete({{ $grade->id }}))">
                                    <i class="ri-delete-bin-line"></i>
                                </button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-5">No classes yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
