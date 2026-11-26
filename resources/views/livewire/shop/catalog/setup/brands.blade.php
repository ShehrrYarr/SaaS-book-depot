<div class="card">
    <div class="card-header hstack flex-wrap gap-3">
        <form wire:submit="add" class="hstack gap-2 flex-grow-1" style="max-width: 30rem" novalidate>
            <div class="flex-grow-1">
                <input type="text" wire:model="newName" placeholder="Add a publisher or brand, e.g. Oxford University Press" aria-label="New publisher or brand" maxlength="100"
                       @class(['form-control', 'is-invalid' => $errors->has('newName')])>
                @error('newName') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <button type="submit" class="btn btn-primary align-self-start">Add</button>
        </form>
        <div class="form-icon ms-auto" style="width: 16rem">
            <input type="search" class="form-control form-control-icon" placeholder="Search" aria-label="Search publishers and brands" wire:model.live.debounce.300ms="search">
            <i class="ri-search-2-line text-muted"></i>
        </div>
    </div>
    <div class="card-body p-0">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr><th scope="col" class="ps-4">Name</th><th scope="col" class="text-end">Items</th><th scope="col" class="text-end pe-4"><span class="visually-hidden">Actions</span></th></tr>
            </thead>
            <tbody>
                @forelse ($brands as $brand)
                    <tr wire:key="brand-{{ $brand->id }}">
                        <td class="ps-4">
                            @if ($editingId === $brand->id)
                                <form wire:submit="saveEdit" class="hstack gap-2" novalidate>
                                    <div class="flex-grow-1">
                                        <input type="text" wire:model="editingName" aria-label="Name" maxlength="100" x-init="$el.focus()" x-on:keydown.escape="$wire.cancelEdit()"
                                               @class(['form-control form-control-sm', 'is-invalid' => $errors->has('editingName')])>
                                        @error('editingName') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-primary align-self-start">Save</button>
                                    <button type="button" class="btn btn-sm btn-light align-self-start" wire:click="cancelEdit">Cancel</button>
                                </form>
                            @else
                                {{ $brand->name }}
                            @endif
                        </td>
                        <td class="text-end">{{ $brand->products_count }}</td>
                        <td class="text-end pe-4 text-nowrap">
                            @if ($editingId !== $brand->id)
                                <button type="button" class="btn btn-sm btn-light" wire:click="startEdit({{ $brand->id }})" x-tooltip="'Rename'" aria-label="Rename"><i class="ri-pencil-line"></i></button>
                                <button type="button" class="btn btn-sm btn-light text-danger" aria-label="Delete" x-tooltip="'Delete'"
                                        x-on:click="BookDepot.confirm({ title: @js("Delete {$brand->name}?"), confirmText: 'Delete' }).then(ok => ok && $wire.delete({{ $brand->id }}))">
                                    <i class="ri-delete-bin-line"></i>
                                </button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center text-muted py-5">{{ $search !== '' ? 'Nothing matches your search.' : 'No publishers or brands yet. They’re also added when you type a new name on an item.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($brands->hasPages())
        <div class="card-footer">{{ $brands->links() }}</div>
    @endif
</div>
