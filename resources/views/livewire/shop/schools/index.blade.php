<div>
    <x-page-header title="Schools" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Schools' => null]">
        <x-slot:actions>
            @if ($canManage)
                <button type="button" class="btn btn-sm btn-primary" wire:click="create"><i class="ri-add-line me-1"></i>Add school</button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="card-header">
            <div class="form-icon" style="max-width: 24rem">
                <input type="search" class="form-control form-control-icon" placeholder="Search name, contact, phone or city" aria-label="Search schools" wire:model.live.debounce.300ms="search">
                <i class="ri-search-2-line text-muted"></i>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <x-table.sort-header column="name" :active="$this->activeSort()" :direction="$direction">School</x-table.sort-header>
                            <th scope="col">Contact</th>
                            <x-table.sort-header column="city" :active="$this->activeSort()" :direction="$direction">City</x-table.sort-header>
                            <x-table.sort-header column="sets" :active="$this->activeSort()" :direction="$direction" align="end">Class sets</x-table.sort-header>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody wire:loading.class="opacity-50">
                        @forelse ($schools as $school)
                            <tr wire:key="school-{{ $school->id }}">
                                <td>
                                    <span class="fw-semibold">{{ $school->name }}</span>
                                    @if ($school->address) <div class="fs-12 text-muted">{{ $school->address }}</div> @endif
                                </td>
                                <td class="fs-13">
                                    {{ $school->contact_person ?? '—' }}
                                    @if ($school->phone) <div class="text-muted">{{ $school->phone }}</div> @endif
                                </td>
                                <td class="fs-13">{{ $school->city ?? '—' }}</td>
                                <td class="text-end">
                                    @if ($school->class_sets_count)
                                        <a href="{{ route('shop.class-sets.index', ['school' => $school->id]) }}" wire:navigate>{{ $school->class_sets_count }}</a>
                                    @else
                                        0
                                    @endif
                                </td>
                                <td>
                                    <span @class(['badge', 'bg-success-subtle text-success' => $school->is_active, 'bg-secondary-subtle text-secondary' => ! $school->is_active])>
                                        {{ $school->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($canManage)
                                        <button type="button" class="btn btn-sm btn-light" wire:click="edit({{ $school->id }})" x-tooltip="'Edit'" aria-label="Edit"><i class="ri-pencil-line"></i></button>
                                        <button type="button" class="btn btn-sm btn-light text-danger" x-tooltip="'Delete'" aria-label="Delete"
                                                x-on:click="BookDepot.confirm({ title: @js("Delete {$school->name}?"), text: 'Only schools without class sets can be deleted.', confirmText: 'Delete' }).then(ok => ok && $wire.delete({{ $school->id }}))">
                                            <i class="ri-delete-bin-line"></i>
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-6">{{ $search !== '' ? 'No schools match your search.' : 'No schools yet. Add the schools whose booklists you stock.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($schools->hasPages())
            <div class="card-footer">{{ $schools->links() }}</div>
        @endif
    </div>

    @if ($showForm)
        <x-modal :title="$editingId ? 'Edit school' : 'Add school'" close="closeForm" size="modal-lg">
            <form wire:submit="save" novalidate>
                <div class="modal-body">
                    <div class="row g-4">
                        <div class="col-12"><x-form.input name="name" label="School name" required maxlength="160" hint="Include the branch if it has several, e.g. “Green Valley School, Model Town”." /></div>
                        <div class="col-md-6"><x-form.input name="contactPerson" label="Contact person" maxlength="120" /></div>
                        <div class="col-md-6"><x-form.input name="phone" label="Phone" type="tel" maxlength="30" /></div>
                        <div class="col-md-6"><x-form.input name="email" label="Email" type="email" maxlength="255" /></div>
                        <div class="col-md-6"><x-form.input name="city" label="City" maxlength="80" /></div>
                        <div class="col-12"><x-form.input name="address" label="Address" maxlength="255" /></div>
                        <div class="col-12">
                            <label class="form-label" for="f-notes">Notes</label>
                            <textarea id="f-notes" rows="2" wire:model="notes" maxlength="1000" @class(['form-control', 'is-invalid' => $errors->has('notes')])></textarea>
                            @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="f-isActive" wire:model="isActive">
                                <label class="form-check-label" for="f-isActive">Active</label>
                            </div>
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
