<div>
    <x-page-header title="Categories" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Products' => route('shop.products.index'), 'Categories' => null]">
        <x-slot:actions>
            <a href="{{ route('shop.catalog.setup') }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-settings-4-line me-1"></i>Catalog setup</a>
            <button type="button" class="btn btn-sm btn-primary" wire:click="create"><i class="ri-add-line me-1"></i>Add category</button>
        </x-slot:actions>
    </x-page-header>

    <p class="text-muted fs-13">Top-level categories become the category tabs at the till. The SKU code starts the SKU of new items in that category, e.g. <code>NBK-00012</code>.</p>

    <div class="row g-4">
        @forelse ($categories as $category)
            <div class="col-xl-6" wire:key="category-{{ $category->id }}">
                <div class="card h-100 mb-0">
                    <div class="card-header hstack gap-2">
                        <div class="flex-grow-1">
                            <h6 class="mb-0 fw-semibold">
                                {{ $category->name }}
                                @if ($category->code) <span class="badge bg-light text-muted font-monospace ms-1">{{ $category->code }}</span> @endif
                                @unless ($category->is_active) <span class="badge bg-secondary-subtle text-secondary ms-1">Hidden</span> @endunless
                            </h6>
                            <span class="fs-12 text-muted">{{ $category->products_count }} {{ Str::plural('item', $category->products_count) }} directly in it</span>
                        </div>
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-light" wire:click="move({{ $category->id }}, 'up')" @disabled($loop->first) aria-label="Move up"><i class="ri-arrow-up-line"></i></button>
                            <button type="button" class="btn btn-light" wire:click="move({{ $category->id }}, 'down')" @disabled($loop->last) aria-label="Move down"><i class="ri-arrow-down-line"></i></button>
                        </div>
                        <button type="button" class="btn btn-sm btn-light" wire:click="edit({{ $category->id }})" x-tooltip="'Edit'" aria-label="Edit"><i class="ri-pencil-line"></i></button>
                        <button type="button" class="btn btn-sm btn-light text-danger" x-tooltip="'Delete'" aria-label="Delete"
                                x-on:click="BookDepot.confirm({ title: @js("Delete {$category->name}?"), text: 'Only empty categories can be deleted.', confirmText: 'Delete' }).then(ok => ok && $wire.delete({{ $category->id }}))">
                            <i class="ri-delete-bin-line"></i>
                        </button>
                    </div>
                    <div class="card-body py-2">
                        <ul class="list-unstyled mb-0">
                            @foreach ($category->children as $child)
                                <li class="hstack gap-2 py-1 border-bottom border-light" wire:key="category-{{ $child->id }}">
                                    <i class="ri-corner-down-right-line text-muted"></i>
                                    <span class="flex-grow-1">
                                        {{ $child->name }}
                                        @unless ($child->is_active) <span class="badge bg-secondary-subtle text-secondary ms-1">Hidden</span> @endunless
                                        <span class="fs-12 text-muted ms-1">{{ $child->products_count }}</span>
                                    </span>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-link text-muted p-1" wire:click="move({{ $child->id }}, 'up')" @disabled($loop->first) aria-label="Move up"><i class="ri-arrow-up-s-line"></i></button>
                                        <button type="button" class="btn btn-link text-muted p-1" wire:click="move({{ $child->id }}, 'down')" @disabled($loop->last) aria-label="Move down"><i class="ri-arrow-down-s-line"></i></button>
                                    </div>
                                    <button type="button" class="btn btn-link btn-sm text-muted p-1" wire:click="edit({{ $child->id }})" aria-label="Edit"><i class="ri-pencil-line"></i></button>
                                    <button type="button" class="btn btn-link btn-sm text-danger p-1" aria-label="Delete"
                                            x-on:click="BookDepot.confirm({ title: @js("Delete {$child->name}?"), text: 'Only empty categories can be deleted.', confirmText: 'Delete' }).then(ok => ok && $wire.delete({{ $child->id }}))">
                                        <i class="ri-delete-bin-line"></i>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn btn-link btn-sm px-0" wire:click="create({{ $category->id }})"><i class="ri-add-line me-1"></i>Add subcategory</button>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card">
                    <div class="card-body text-center py-8">
                        <h5 class="fw-semibold">No categories yet</h5>
                        <p class="text-muted">Start with your main sections, e.g. Textbooks, Notebooks &amp; Registers, Uniforms.</p>
                        <button type="button" class="btn btn-primary" wire:click="create">Add a category</button>
                    </div>
                </div>
            </div>
        @endforelse
    </div>

    @if ($showForm)
        <x-modal :title="$editingId ? 'Edit category' : ($parentId ? 'Add subcategory' : 'Add category')" close="closeForm">
            <form wire:submit="save" novalidate>
                <div class="modal-body vstack gap-4">
                    <x-form.input name="name" label="Name" required maxlength="80" />
                    <div>
                        <label class="form-label" for="f-parentId">Inside</label>
                        <select id="f-parentId" wire:model.live="parentId" @class(['form-select', 'is-invalid' => $errors->has('parentId')]) @disabled($editingHasChildren)>
                            <option value="">Nothing (top-level category)</option>
                            @foreach ($categories as $category)
                                @continue($category->id === $editingId)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                        @error('parentId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    @if ($parentId === '')
                        <x-form.input name="code" label="SKU code" maxlength="6" class="text-uppercase font-monospace"
                                      hint="2–4 letters, e.g. NBK. Subcategories use their parent’s code." />
                    @endif
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="f-isActive" wire:model="isActive">
                        <label class="form-check-label" for="f-isActive">Show at the till</label>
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
