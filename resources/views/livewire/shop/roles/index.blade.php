<div>
    <x-page-header title="Roles & permissions" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Roles & permissions' => null]">
        <x-slot:actions>
            <a href="{{ route('shop.roles.create') }}" wire:navigate class="btn btn-sm btn-primary">
                <i class="ri-add-line me-1"></i>New role
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4">
        @foreach ($roles as $role)
            <div class="col-md-6 col-xl-4" wire:key="role-{{ $role->id }}">
                <div class="card card-h-100 mb-0">
                    <div class="card-body vstack gap-3">
                        <div class="hstack gap-2">
                            <span class="avatar avatar-sm rounded-2 {{ $role->is_system ? 'bg-primary-subtle text-primary' : 'bg-light text-muted' }} d-inline-flex align-items-center justify-content-center">
                                <i class="{{ $role->is_system ? 'ri-shield-star-line' : 'ri-shield-user-line' }}"></i>
                            </span>
                            <h5 class="mb-0 fw-semibold flex-grow-1">{{ $role->name }}</h5>
                            @if ($role->is_system)
                                <span class="badge bg-primary-subtle text-primary">Protected</span>
                            @endif
                        </div>
                        <p class="text-muted mb-0 fs-13 flex-grow-1">{{ $role->description ?: 'No description.' }}</p>
                        <div class="hstack flex-wrap gap-3 fs-12 text-muted">
                            <span><i class="ri-team-line me-1"></i>{{ $role->users_count }} {{ str('staff member')->plural($role->users_count) }}</span>
                            <span><i class="ri-key-line me-1"></i>{{ $role->permissions_count }} of {{ $totalPermissions }} permissions</span>
                            <span><i class="ri-percent-line me-1"></i>{{ $role->max_discount_percent === null ? 'No discount limit' : 'Max discount '.rtrim(rtrim(number_format((float) $role->max_discount_percent, 2), '0'), '.').'%' }}</span>
                        </div>
                    </div>
                    <div class="card-footer hstack gap-2">
                        <a href="{{ route('shop.roles.edit', ['role' => $role->id]) }}" wire:navigate class="btn btn-sm btn-light flex-grow-1">
                            {{ $role->is_system ? 'View' : 'Edit' }}
                        </a>
                        @unless ($role->is_system)
                            <button type="button" class="btn btn-sm btn-light text-danger" x-tooltip="'Delete role'"
                                    x-on:click="BookDepot.confirm({ title: @js("Delete the {$role->name} role?"), text: 'Only roles with no staff can be deleted.', confirmText: 'Delete role' }).then(ok => ok && $wire.delete({{ $role->id }}))">
                                <i class="ri-delete-bin-line"></i>
                            </button>
                        @endunless
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
