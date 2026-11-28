<div>
    <x-page-header title="Staff" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Staff' => null]">
        <x-slot:actions>
            <button type="button" class="btn btn-sm btn-primary" wire:click="create">
                <i class="ri-user-add-line me-1"></i>Add staff member
            </button>
        </x-slot:actions>
    </x-page-header>

    @if ($revealed)
        <div class="alert alert-success d-flex align-items-start gap-3" role="alert">
            <i class="ri-key-2-line fs-4"></i>
            <div class="flex-grow-1 fs-13">
                <strong>{{ $revealed['title'] }}.</strong>
                Sign-in page: <code>{{ $currentShop->loginUrl() }}</code> · Email: <code>{{ $revealed['email'] }}</code> ·
                Password: <code class="fs-14">{{ $revealed['password'] }}</code>
                <div class="text-muted">Pass these on now: the password isn’t shown again.</div>
            </div>
            <button type="button" class="btn-close" aria-label="Dismiss" wire:click="dismissRevealed"></button>
        </div>
    @endif

    @error('staff') <div class="alert alert-danger">{{ $message }}</div> @enderror

    <div class="card">
        <div class="card-header hstack flex-wrap gap-3">
            <div class="form-icon flex-grow-1" style="max-width: 22rem">
                <input type="search" class="form-control form-control-icon" placeholder="Search name, email or phone"
                       aria-label="Search staff" wire:model.live.debounce.300ms="search">
                <i class="ri-search-2-line text-muted"></i>
            </div>
            <select class="form-select w-auto" wire:model.live="roleFilter" aria-label="Filter by role">
                <option value="">All roles</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->id }}">{{ $role->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <x-table.sort-header column="name" :active="$this->activeSort()" :direction="$direction">Name</x-table.sort-header>
                            <th scope="col">Role</th>
                            <th scope="col">Status</th>
                            <x-table.sort-header column="last_login" :active="$this->activeSort()" :direction="$direction">Last sign-in</x-table.sort-header>
                            <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody wire:loading.class="opacity-50">
                        @forelse ($users as $user)
                            <tr wire:key="user-{{ $user->id }}">
                                <td>
                                    <div class="hstack gap-3">
                                        <span class="avatar avatar-sm avatar-title rounded-circle bg-primary-subtle text-primary fw-semibold">{{ $user->initials() }}</span>
                                        <span>
                                            <span class="d-block fw-semibold">{{ $user->name }} @if ($user->id === $me)<span class="badge bg-light text-muted ms-1">You</span>@endif</span>
                                            <span class="d-block fs-12 text-muted">{{ $user->email }}@if ($user->phone) · {{ $user->phone }}@endif</span>
                                        </span>
                                    </div>
                                </td>
                                <td>{{ $user->roles->first()?->name ?? '—' }}</td>
                                <td>
                                    <span @class(['badge', 'bg-success-subtle text-success' => $user->is_active, 'bg-secondary-subtle text-secondary' => ! $user->is_active])>
                                        {{ $user->is_active ? 'Active' : 'Deactivated' }}
                                    </span>
                                </td>
                                <td class="text-muted fs-12">{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                                <td class="text-end text-nowrap">
                                    @unless ($canManage($user))
                                        <span class="text-muted fs-12" x-tooltip="'Only a Shop Admin can change this account'"><i class="ri-lock-line me-1"></i>Shop Admin only</span>
                                    @else
                                    <button type="button" class="btn btn-sm btn-light" wire:click="edit({{ $user->id }})" x-tooltip="'Edit'">
                                        <i class="ri-pencil-line"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-light" wire:click="startReset({{ $user->id }})" x-tooltip="'Reset password'">
                                        <i class="ri-key-2-line"></i>
                                    </button>
                                    @if ($user->id !== $me)
                                        @if ($user->is_active)
                                            <button type="button" class="btn btn-sm btn-light text-danger" x-tooltip="'Deactivate'"
                                                    x-on:click="BookDepot.confirm({ title: @js("Deactivate {$user->name}?"), text: 'They’re signed out and can’t sign in until reactivated. Their history is kept.', confirmText: 'Deactivate' }).then(ok => ok && $wire.toggleActive({{ $user->id }}))">
                                                <i class="ri-user-unfollow-line"></i>
                                            </button>
                                        @else
                                            <button type="button" class="btn btn-sm btn-light text-success" x-tooltip="'Reactivate'" wire:click="toggleActive({{ $user->id }})">
                                                <i class="ri-user-follow-line"></i>
                                            </button>
                                        @endif
                                    @endif
                                    @endunless
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-6">No staff match your search.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($users->hasPages())
            <div class="card-footer">{{ $users->links() }}</div>
        @endif
    </div>

    @if ($showForm)
        <x-modal :title="$editingId ? 'Edit staff member' : 'Add staff member'" close="closeForm">
            <form wire:submit="save" novalidate>
                <div class="modal-body vstack gap-4">
                    <x-form.input name="name" label="Full name" required />
                    <x-form.input name="email" label="Email (used to sign in)" type="email" required autocomplete="off" />
                    <x-form.input name="phone" label="Phone" type="tel" />
                    <div>
                        <label class="form-label" for="f-roleId">Role<span class="text-danger ms-1">*</span></label>
                        <select id="f-roleId" wire:model="roleId" @class(['form-select', 'is-invalid' => $errors->has('roleId')])>
                            <option value="">Choose a role</option>
                            @foreach ($grantable as $role)
                                <option value="{{ $role->id }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                        @error('roleId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">What each role can do is set under <a href="{{ route('shop.roles.index') }}" wire:navigate>Roles &amp; permissions</a>.</div>
                    </div>
                    @unless ($editingId)
                        <div>
                            <label class="form-label" for="f-password">Password<span class="text-danger ms-1">*</span></label>
                            <input type="text" id="f-password" wire:model="password" autocomplete="new-password"
                                   @class(['form-control font-monospace', 'is-invalid' => $errors->has('password')])>
                            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">Generated for you; change it if you like. They can change it after signing in.</div>
                        </div>
                    @endunless
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="f-isActive" wire:model="isActive">
                        <label class="form-check-label" for="f-isActive">Can sign in</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" wire:click="closeForm">Cancel</button>
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading wire:target="save" class="spinner-border spinner-border-sm me-1" role="status"></span>
                        {{ $editingId ? 'Save changes' : 'Add staff member' }}
                    </button>
                </div>
            </form>
        </x-modal>
    @endif

    @if ($resettingId)
        <x-modal title="Reset password" close="closeReset">
            <form wire:submit="resetPassword" novalidate>
                <div class="modal-body">
                    <label class="form-label" for="f-newPassword">New password</label>
                    <input type="text" id="f-newPassword" wire:model="newPassword" autocomplete="new-password"
                           @class(['form-control font-monospace', 'is-invalid' => $errors->has('newPassword')])>
                    @error('newPassword') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text">They’ll be signed out of devices where they chose “keep me signed in”.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" wire:click="closeReset">Cancel</button>
                    <button type="submit" class="btn btn-primary">Set new password</button>
                </div>
            </form>
        </x-modal>
    @endif
</div>
