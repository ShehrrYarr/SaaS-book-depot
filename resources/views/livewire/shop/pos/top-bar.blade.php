{{--
    The till's top bar: back to the dashboard, the shop, and (with a shift
    open) Return, Held, Sales and Shift, which call the posTerminal Alpine
    component around it. Variables: $shift, $config, $user.
--}}
@php($accountRole = $user->primaryRole()?->name ?? 'Staff')
<header class="pos-top">
    <a href="{{ route('shop.dashboard') }}" wire:navigate class="btn btn-light icon-btn flex-shrink-0" aria-label="Back to the dashboard" title="Back to the dashboard">
        <i class="ri-arrow-left-line fs-18"></i>
    </a>
    <div class="pos-brand">
        @if ($currentShop->logoUrl())
            <img src="{{ $currentShop->logoUrl() }}" alt="" class="pos-logo">
        @else
            <span class="pos-logo" aria-hidden="true"><i class="ri-shopping-cart-2-line"></i></span>
        @endif
        <div class="min-w-0">
            <div class="pos-shop text-truncate">{{ $currentShop->name }}</div>
            <div class="pos-sub text-truncate">Point of sale{{ $shift ? ' · '.$shift->title() : '' }}</div>
        </div>
    </div>

    <div class="pos-top-actions" @if ($shift) wire:ignore @endif>
        @if ($shift)
            <div class="pos-keys d-none d-xxl-flex">
                <kbd>F2</kbd> search · <kbd>F4</kbd> customer · <kbd>F8</kbd> hold · <kbd>F9</kbd> pay
            </div>
            <button type="button" class="btn btn-light btn-sm d-inline-flex align-items-center text-nowrap" x-on:click="openReturn()" title="Return or exchange">
                <i class="ri-arrow-go-back-line"></i><span class="d-none d-lg-inline ms-1">Return</span>
            </button>
            <button type="button" class="btn btn-sm d-inline-flex align-items-center text-nowrap" :class="held > 0 ? 'btn-warning' : 'btn-light'" x-on:click="openHeld()" title="Carts on hold">
                <i class="ri-pause-circle-line"></i><span class="d-none d-sm-inline ms-1">Held</span>
                <span class="badge rounded-pill bg-body text-body ms-1" x-show="held > 0" x-text="held" x-cloak></span>
            </button>
            <a href="{{ route('shop.sales.index') }}" wire:navigate class="btn btn-light btn-sm d-none d-md-inline-flex align-items-center" title="Sales">
                <i class="ri-file-list-3-line"></i><span class="d-none d-xl-inline ms-1">Sales</span>
            </a>
            <a href="{{ $config['shift']['url'] }}" wire:navigate class="btn btn-light btn-sm d-none d-md-inline-flex align-items-center" title="Your shift: count the drawer and close it">
                <i class="ri-safe-2-line"></i><span class="d-none d-xl-inline ms-1">Shift</span>
            </a>
        @endif
        <button type="button" data-action="fullscreen" class="btn icon-btn btn-text-primary rounded-circle custom-toggle d-none d-sm-block" aria-pressed="false">
            <span class="visually-hidden">Full screen</span>
            <span class="icon-on"><i class="ri-fullscreen-exit-line fs-16"></i></span>
            <span class="icon-off"><i class="ri-fullscreen-line fs-16"></i></span>
        </button>
        <button type="button" class="btn icon-btn btn-text-primary rounded-circle" x-data x-on:click="BookDepot.toggleTheme()" title="Light or dark">
            <span class="visually-hidden">Light or dark</span>
            <i class="ri-contrast-2-line fs-18"></i>
        </button>
        <div class="dropdown">
            <button type="button" class="btn p-0 border-0" data-bs-toggle="dropdown" aria-expanded="false" title="{{ $user->name }}">
                <span class="avatar avatar-sm rounded-circle bg-primary-subtle text-primary fw-semibold d-inline-flex align-items-center justify-content-center">{{ str($user->name)->substr(0, 1)->upper() }}</span>
                <span class="visually-hidden">Your account</span>
            </button>
            <div class="dropdown-menu dropdown-menu-end">
                <div class="dropdown-header">
                    <div class="fw-semibold text-body">{{ $user->name }}</div>
                    <div class="fs-12">{{ $accountRole }}</div>
                </div>
                <a class="dropdown-item" href="{{ route('shop.account') }}" wire:navigate><i class="ri-user-settings-line me-2"></i>My account</a>
                <a class="dropdown-item" href="{{ route('shop.shifts.index') }}" wire:navigate><i class="ri-safe-2-line me-2"></i>Shifts</a>
                <div class="dropdown-divider"></div>
                @if (\App\Support\Impersonation::active())
                    <form method="POST" action="{{ route('shop.impersonation.leave') }}">
                        @csrf
                        <button type="submit" class="dropdown-item text-warning"><i class="ri-arrow-go-back-line me-2"></i>End support session</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('shop.logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger"><i class="ri-logout-box-r-line me-2"></i>Sign out</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</header>
