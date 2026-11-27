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

            @if ($canApprove)
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Approval PIN</h5>
                        <p class="text-muted fs-13 mb-0 mt-1">When a cashier’s role doesn’t allow something (a bigger discount, a changed price, credit, a return), you can approve it at their till by typing this PIN. Each approval is logged.</p>
                    </div>
                    <div class="card-body">
                        @if ($supportSession)
                            <div class="alert alert-warning mb-0">PINs can’t be changed during a support session.</div>
                        @else
                            <form wire:submit="savePin" class="vstack gap-4" novalidate>
                                <div class="row g-3">
                                    <div class="col-6"><x-form.input name="pin" :label="$hasPin ? 'New PIN' : 'PIN'" type="password" inputmode="numeric" maxlength="8" autocomplete="off" required /></div>
                                    <div class="col-6"><x-form.input name="pin_confirmation" label="Repeat PIN" type="password" inputmode="numeric" maxlength="8" autocomplete="off" required /></div>
                                </div>
                                <div class="hstack gap-2">
                                    <span class="text-muted fs-13 flex-grow-1">{{ $hasPin ? 'You have a PIN.' : 'No PIN set yet.' }} 4–8 digits; keep it to yourself.</span>
                                    @if ($hasPin)
                                        <button type="button" class="btn btn-link text-danger" wire:click="removePin" wire:confirm="Remove your PIN? You won’t be able to approve at the till.">Remove</button>
                                    @endif
                                    <button type="submit" class="btn btn-primary">Save PIN</button>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
