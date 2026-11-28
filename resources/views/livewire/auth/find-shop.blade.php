<div>
    <x-auth-card>
        <div class="text-center mb-6">
            <span class="avatar avatar-lg rounded-3 bg-primary text-white d-inline-flex align-items-center justify-content-center mb-4">
                <i class="ri-book-open-line fs-3"></i>
            </span>
            <h4 class="fw-semibold mb-1">Find your shop</h4>
            <p class="text-muted mb-0">Enter the shop code your shop admin gave you.</p>
        </div>

        @if ($recent)
            <a href="{{ $recent['login_url'] }}" class="card card-body border shadow-none mb-5 text-reset hstack gap-3">
                @if ($recent['logo'])
                    <img src="{{ $recent['logo'] }}" alt="" class="avatar rounded-2 object-fit-contain">
                @else
                    <span class="avatar avatar-title rounded-2 bg-primary-subtle text-primary fw-semibold">{{ $recent['initials'] }}</span>
                @endif
                <span class="flex-grow-1 text-start">
                    <span class="d-block fs-12 text-muted">Continue to</span>
                    <span class="d-block fw-semibold">{{ $recent['name'] }}</span>
                    @if ($recent['city'])
                        <span class="d-block fs-12 text-muted">{{ $recent['city'] }}</span>
                    @endif
                </span>
                <i class="ri-arrow-right-line fs-5 text-muted"></i>
            </a>
        @endif

        <form wire:submit="find" class="vstack gap-4" novalidate>
            <div>
                <label for="shop-code" class="form-label">Shop code</label>
                <input type="text" id="shop-code" wire:model="code" autocomplete="organization" autocapitalize="none" spellcheck="false"
                       @class(['form-control form-control-lg', 'is-invalid' => $errors->has('code')]) placeholder="e.g. al-noor" autofocus>
                @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <button type="submit" class="btn btn-primary btn-lg w-100" wire:loading.attr="disabled">
                <span wire:loading wire:target="find" class="spinner-border spinner-border-sm me-2" role="status"></span>
                Continue
            </button>
        </form>

        <x-slot:footer>
            <a href="{{ route('home') }}" class="text-muted"><i class="ri-arrow-left-line me-1"></i>About {{ config('app.name') }}</a>
            <span class="mx-2">·</span>
            <a href="{{ route('admin.login') }}" class="text-muted"><i class="ri-shield-star-line me-1"></i>Platform admin sign-in</a>
            @if (app()->environment('local'))
                <span class="mx-2">·</span>
                <a href="{{ route('dev.playground') }}" class="text-muted">SPA playground</a>
            @endif
        </x-slot:footer>
    </x-auth-card>
</div>
