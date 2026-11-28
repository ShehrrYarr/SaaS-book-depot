<div>
    <x-page-header :title="$pageTitle" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Roles & permissions' => route('shop.roles.index'), $pageTitle => null]" />

    @if ($this->isProtected())
        <div class="alert alert-primary d-flex gap-3 align-items-center" role="status">
            <i class="ri-shield-star-line fs-4"></i>
            <div>The Shop Admin role is protected: it always has every permission, including ones added in future updates, and has no discount limit.</div>
        </div>
    @elseif ($this->isLocked())
        <div class="alert alert-warning d-flex gap-3 align-items-center" role="status">
            <i class="ri-lock-line fs-4"></i>
            <div>This role has access you don’t have yourself, so only a Shop Admin can change it.</div>
        </div>
    @elseif ($held !== null)
        <div class="alert alert-light d-flex gap-3 align-items-center" role="status">
            <i class="ri-information-line fs-4"></i>
            <div>You can give only the permissions you have yourself; the others are greyed out.</div>
        </div>
    @endif

    <form wire:submit="save" novalidate>
        <div class="row g-4">
            <div class="col-xl-4">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Role</h5></div>
                    <div class="card-body vstack gap-4">
                        <x-form.input name="name" label="Name" required :disabled="$this->isLocked()" placeholder="e.g. Senior Cashier" />
                        <div>
                            <label class="form-label" for="f-description">Description</label>
                            <textarea id="f-description" rows="3" wire:model="description" @disabled($this->isLocked())
                                      @class(['form-control', 'is-invalid' => $errors->has('description')]) placeholder="What this role is for"></textarea>
                            @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="f-maxDiscount">Maximum discount at the till</label>
                            <div class="input-group has-validation">
                                <input type="number" id="f-maxDiscount" min="0" max="100" step="0.5" wire:model="maxDiscount" @disabled($this->isLocked())
                                       @class(['form-control', 'is-invalid' => $errors->has('maxDiscount')]) placeholder="No limit">
                                <span class="input-group-text">%</span>
                                @error('maxDiscount') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="form-text">Applies when the role can give discounts. Leave empty for no limit; above it, the POS asks for an admin’s PIN.</div>
                        </div>
                    </div>
                </div>
                @unless ($this->isLocked())
                    <div class="hstack gap-2 justify-content-end">
                        <a href="{{ route('shop.roles.index') }}" wire:navigate class="btn btn-light">Cancel</a>
                        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
                            <span wire:loading wire:target="save" class="spinner-border spinner-border-sm me-1" role="status"></span>
                            Save role
                        </button>
                    </div>
                @endunless
            </div>

            <div class="col-xl-8">
                <div class="card">
                    <div class="card-header hstack">
                        <h5 class="card-title mb-0 flex-grow-1">Permissions</h5>
                        <span class="badge bg-light text-muted">{{ count($permissions) }} selected</span>
                    </div>
                    <div class="card-body vstack gap-5">
                        @error('permissions') <div class="alert alert-danger mb-0">{{ $message }}</div> @enderror
                        @foreach ($groups as $key => $group)
                            @php
                                $groupPermissions = array_keys($group['permissions']);
                                $selectedInGroup = count(array_intersect($groupPermissions, $permissions));
                            @endphp
                            <fieldset wire:key="group-{{ $key }}">
                                <div class="hstack gap-2 mb-2">
                                    <i class="{{ $group['icon'] }} text-primary"></i>
                                    <legend class="fs-14 fw-semibold mb-0 flex-grow-1 float-none w-auto">{{ $group['label'] }}</legend>
                                    <span class="fs-12 text-muted">{{ $selectedInGroup }}/{{ count($groupPermissions) }}</span>
                                    @unless ($this->isLocked())
                                        <button type="button" class="btn btn-link btn-sm p-0" wire:click="toggleGroup('{{ $key }}')">
                                            {{ $selectedInGroup === count($groupPermissions) ? 'Clear all' : 'Select all' }}
                                        </button>
                                    @endunless
                                </div>
                                <div class="row g-2">
                                    @foreach ($group['permissions'] as $permission => $label)
                                        <div class="col-md-6">
                                            <label class="form-check border rounded-2 p-3 ps-8 mb-0 h-100 d-block cursor-pointer" for="perm-{{ $permission }}">
                                                <input class="form-check-input" type="checkbox" id="perm-{{ $permission }}" value="{{ $permission }}"
                                                       wire:model="permissions" @disabled($this->isLocked() || ($held !== null && ! in_array($permission, $held, true)))>
                                                <span class="form-check-label fs-13">{{ $label }}</span>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
