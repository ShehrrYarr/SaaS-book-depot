<div>
    <x-auth-card>
        <div class="text-center mb-6">
            <span class="avatar avatar-lg rounded-3 bg-primary text-white d-inline-flex align-items-center justify-content-center mb-4">
                <i class="ri-shield-star-line fs-3"></i>
            </span>
            <h4 class="fw-semibold mb-1">{{ config('app.name') }} Super Admin</h4>
            <p class="text-muted mb-0">Sign in to manage shops on the platform.</p>
        </div>

        <form wire:submit="login" class="vstack gap-4" novalidate>
            <div>
                <label for="admin-email" class="form-label">Email</label>
                <input type="email" id="admin-email" wire:model="email" autocomplete="username"
                       @class(['form-control', 'is-invalid' => $errors->has('email')]) autofocus>
                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div>
                <label for="admin-password" class="form-label">Password</label>
                <div class="input-group">
                    <input type="password" id="admin-password" wire:model="password" autocomplete="current-password"
                           @class(['form-control', 'is-invalid' => $errors->has('password')])>
                    <button type="button" class="input-group-text bg-transparent toggle-password" aria-label="Show or hide password">
                        <i class="ri-eye-off-line text-muted toggle-icon"></i>
                    </button>
                </div>
                @error('password') <div class="text-danger fs-12 mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="admin-remember" wire:model="remember">
                <label class="form-check-label" for="admin-remember">Keep me signed in</label>
            </div>

            <button type="submit" class="btn btn-primary w-100" wire:loading.attr="disabled">
                <span wire:loading wire:target="login" class="spinner-border spinner-border-sm me-2" role="status"></span>
                Sign in
            </button>
        </form>

        <x-slot:footer>
            <a href="{{ route('find-shop') }}" class="text-muted"><i class="ri-arrow-left-line me-1"></i>Shop staff sign in here instead</a>
        </x-slot:footer>
    </x-auth-card>
</div>
