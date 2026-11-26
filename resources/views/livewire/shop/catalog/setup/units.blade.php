<div>
    <div class="card">
        <div class="card-header hstack gap-3">
            <p class="text-muted fs-13 mb-0 flex-grow-1">Each item counts stock in a base unit (Piece, Sheet) and can also be sold in packs (Dozen, Box, Ream) with their own prices and barcodes.</p>
            <button type="button" class="btn btn-sm btn-primary" wire:click="create"><i class="ri-add-line me-1"></i>Add unit</button>
        </div>
        <div class="card-body p-0">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-4">Unit</th>
                        <th scope="col">Short name</th>
                        <th scope="col">Usual pack size</th>
                        <th scope="col" class="text-end">Base unit of</th>
                        <th scope="col" class="text-end">Pack on</th>
                        <th scope="col" class="text-end pe-4"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($units as $unit)
                        <tr wire:key="unit-{{ $unit->id }}">
                            <td class="ps-4 fw-semibold">{{ $unit->name }}</td>
                            <td><code>{{ $unit->short_name }}</code></td>
                            <td>{{ $unit->default_factor !== null ? qty($unit->default_factor) : '—' }}</td>
                            <td class="text-end">{{ $baseCounts[$unit->id] ?? 0 }} {{ Str::plural('item', $baseCounts[$unit->id] ?? 0) }}</td>
                            <td class="text-end">{{ $packCounts[$unit->id] ?? 0 }} {{ Str::plural('item', $packCounts[$unit->id] ?? 0) }}</td>
                            <td class="text-end pe-4 text-nowrap">
                                <button type="button" class="btn btn-sm btn-light" wire:click="edit({{ $unit->id }})" x-tooltip="'Edit'" aria-label="Edit"><i class="ri-pencil-line"></i></button>
                                <button type="button" class="btn btn-sm btn-light text-danger" aria-label="Delete" x-tooltip="'Delete'"
                                        x-on:click="BookDepot.confirm({ title: @js("Delete {$unit->name}?"), confirmText: 'Delete' }).then(ok => ok && $wire.delete({{ $unit->id }}))">
                                    <i class="ri-delete-bin-line"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if ($showForm)
        <x-modal :title="$editingId ? 'Edit unit' : 'Add unit'" close="closeForm">
            <form wire:submit="save" novalidate>
                <div class="modal-body vstack gap-4">
                    <x-form.input name="name" label="Name" required maxlength="30" hint="e.g. Packet, Half ream" />
                    <x-form.input name="shortName" label="Short name" required maxlength="10" hint="Shown next to quantities, e.g. pkt" />
                    <x-form.input name="defaultFactor" label="Usual pack size" inputmode="decimal"
                                  hint="Pre-fills how many base units the pack holds, e.g. 12 for a dozen. Leave empty if it varies." />
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" wire:click="closeForm">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>
        </x-modal>
    @endif
</div>
