<div>
    <x-auth-card>
        <div class="text-center mb-6">
            @if ($shop->logoUrl())
                <img src="{{ $shop->logoUrl() }}" alt="{{ $shop->name }} logo" class="mb-4 rounded-3 object-fit-contain" style="max-height: 72px; max-width: 200px">
            @else
                <span class="avatar avatar-lg rounded-3 bg-primary-subtle text-primary fw-bold fs-4 d-inline-flex align-items-center justify-content-center mb-4">
                    {{ $shop->initials() }}
                </span>
            @endif
            <h4 class="fw-semibold mb-1">{{ $shop->name }}</h4>
            <p class="text-muted mb-0">
                @if ($shop->city) {{ $shop->city }} · @endif Staff sign in
            </p>
        </div>

        @php
            $noticeText = match ($notice) {
                'signed-out' => 'You’ve signed out.',
                'support-ended' => 'The support session has ended.',
                'deactivated' => 'Your account has been deactivated. Ask your shop admin.',
                default => null,
            };
        @endphp
        @if ($noticeText && ! $blockedReason)
            <div class="alert alert-info py-2 fs-13" role="status">{{ $noticeText }}</div>
        @endif

        @if ($blockedReason)
            <div class="alert alert-danger" role="alert">
                <h6 class="alert-heading fw-semibold mb-1">
                    {{ $blockedReason === 'suspended' ? 'This shop is suspended' : 'This shop’s subscription has expired' }}
                </h6>
                <p class="mb-0 fs-13">
                    Staff can’t sign in at the moment. Please contact {{ $support['name'] }}
                    @if ($support['phone']) on {{ $support['phone'] }} @endif
                    @if ($support['email']) ({{ $support['email'] }}) @endif
                    to restore access.
                </p>
            </div>
        @elseif ($otherShop)
            <div class="alert alert-warning" role="alert">
                <p class="mb-3 fs-13">You’re signed in to <strong>{{ $otherShop->name }}</strong> on this browser. One shop at a time can be open.</p>
                <div class="hstack flex-wrap gap-2">
                    <a href="{{ route('shop.dashboard', ['shop' => $otherShop]) }}" class="btn btn-sm btn-light">Back to {{ $otherShop->name }}</a>
                    <button type="button" class="btn btn-sm btn-warning" wire:click="signOutOtherShop">Sign out and continue</button>
                </div>
            </div>
        @else
            <form wire:submit="login" class="vstack gap-4" novalidate>
                <div>
                    <label for="shop-email" class="form-label">Email</label>
                    <input type="email" id="shop-email" wire:model="email" autocomplete="username"
                           @class(['form-control', 'is-invalid' => $errors->has('email')]) autofocus>
                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label for="shop-password" class="form-label">Password</label>
                    <div class="input-group">
                        <input type="password" id="shop-password" wire:model="password" autocomplete="current-password"
                               @class(['form-control', 'is-invalid' => $errors->has('password')])>
                        <button type="button" class="input-group-text bg-transparent toggle-password" aria-label="Show or hide password">
                            <i class="ri-eye-off-line text-muted toggle-icon"></i>
                        </button>
                    </div>
                    @error('password') <div class="text-danger fs-12 mt-1">{{ $message }}</div> @enderror
                </div>

                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="shop-remember" wire:model="remember">
                    <label class="form-check-label" for="shop-remember">Keep me signed in on this device</label>
                </div>

                <button type="submit" class="btn btn-primary w-100" wire:loading.attr="disabled">
                    <span wire:loading wire:target="login" class="spinner-border spinner-border-sm me-2" role="status"></span>
                    Sign in
                </button>
            </form>
        @endif

        <x-slot:footer>
            Not {{ $shop->name }}? <a href="{{ route('find-shop') }}">Find your shop</a>
        </x-slot:footer>
    </x-auth-card>
</div>
