<div>
    <x-page-header title="My account" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'My account' => null]" />

    <div class="row g-4">
        <div class="col-xl-6">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">Profile</h5></div>
                <div class="card-body">
                    <form wire:submit="saveProfile" class="vstack gap-4" novalidate>
                        <x-form.input name="name" label="Full name" required />
                        <div>
                            <label class="form-label" for="account-email">Email</label>
                            <input type="email" id="account-email" class="form-control" value="{{ $user->email }}" readonly>
                            <div class="form-text">You sign in with this. A Shop Admin can change it from the Staff page.</div>
                        </div>
                        <x-form.input name="phone" label="Phone" type="tel" />
                        <div class="text-end">
                            <button type="submit" class="btn btn-primary">Save profile</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">Change password</h5></div>
                <div class="card-body">
                    @if ($supportSession)
                        <div class="alert alert-warning mb-0">Password changes are disabled during a support session.</div>
                    @else
                        <form wire:submit="changePassword" class="vstack gap-4" novalidate>
                            <x-form.input name="currentPassword" label="Current password" type="password" required autocomplete="current-password" />
                            <x-form.input name="password" label="New password" type="password" required autocomplete="new-password" hint="At least 8 characters." />
                            <x-form.input name="password_confirmation" label="Repeat new password" type="password" required autocomplete="new-password" />
                            <div class="text-end">
                                <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="changePassword">
                                    <span wire:loading wire:target="changePassword" class="spinner-border spinner-border-sm me-1" role="status"></span>
                                    Change password
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
