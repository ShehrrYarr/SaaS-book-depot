{{--
    App header, trimmed from Herozi's demo header. Rendered once per full page
    load: it lives in a @persist block, so wire:navigate keeps it mounted.
    The light/dark buttons are wired by Herozi's layout.js (by id); the
    fullscreen button by spa.js (data-action="fullscreen").
--}}
<header class="app-header">
    <div class="container-fluid">
        <div class="nav-header">

            <div class="header-left hstack gap-3">
                {{-- Logo shown when the menu runs across the top (horizontal layout) --}}
                <div class="app-sidebar-logo app-horizontal-logo justify-content-center align-items-center">
                    <a href="{{ $homeUrl }}" wire:navigate>
                        @include('layouts.partials.brand')
                    </a>
                </div>

                <button type="button" class="btn btn-light-light icon-btn sidebar-toggle d-none d-md-block" aria-expanded="false" aria-controls="sidebarMenu">
                    <span class="visually-hidden">Toggle sidebar</span>
                    <i class="ri-menu-2-fill"></i>
                </button>

                <button type="button" class="btn btn-light-light icon-btn d-md-none small-screen-toggle" data-bs-toggle="offcanvas" data-bs-target="#smallScreenSidebar" aria-controls="smallScreenSidebar">
                    <span class="visually-hidden">Open menu</span>
                    <i class="ri-arrow-right-fill"></i>
                </button>

                <button type="button" class="btn btn-light-light icon-btn d-lg-none small-screen-horizontal-toggle" aria-expanded="false" aria-controls="sidebarMenu">
                    <span class="visually-hidden">Open menu</span>
                    <i class="ri-arrow-right-fill"></i>
                </button>

                @if ($area === 'dev')
                    <span class="badge bg-warning-subtle text-warning fw-semibold d-none d-sm-inline-block">
                        <i class="ri-flask-line me-1"></i>Developer playground · local only
                    </span>
                @elseif ($area === 'admin')
                    <span class="badge bg-primary-subtle text-primary fw-semibold d-none d-sm-inline-block">
                        <i class="ri-shield-star-line me-1"></i>Super Admin
                    </span>
                @elseif ($area === 'shop' && isset($currentShop))
                    <span class="hstack gap-2 d-none d-sm-flex">
                        @if ($currentShop->logoUrl())
                            <img src="{{ $currentShop->logoUrl() }}" alt="" class="avatar avatar-xs rounded-2 object-fit-contain">
                        @endif
                        <span class="fw-semibold text-truncate" style="max-width: 18rem">{{ $currentShop->name }}</span>
                    </span>
                @endif
            </div>

            <div class="header-right hstack gap-3">
                <div class="hstack gap-0 gap-sm-1">
                    {{-- Light / dark / system theme --}}
                    <div class="dropdown features-dropdown">
                        <button type="button" class="btn icon-btn btn-text-primary rounded-circle" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="visually-hidden">Light or dark mode</span>
                            <i class="ri-contrast-2-line fs-20"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end">
                            <div class="dropdown-item cursor-pointer" id="light-theme" role="button">
                                <span class="hstack gap-2 align-middle"><i class="ri-sun-line"></i>Light</span>
                            </div>
                            <div class="dropdown-item cursor-pointer" id="dark-theme" role="button">
                                <span class="hstack gap-2 align-middle"><i class="ri-moon-clear-line"></i>Dark</span>
                            </div>
                            <div class="dropdown-item cursor-pointer" id="system-theme" role="button">
                                <span class="hstack gap-2 align-middle"><i class="ri-computer-line"></i>System</span>
                            </div>
                        </div>
                    </div>

                    {{-- Fullscreen --}}
                    <button type="button" id="fullscreen-button" data-action="fullscreen" class="btn icon-btn btn-text-primary rounded-circle custom-toggle d-none d-sm-block" aria-pressed="false">
                        <span class="visually-hidden">Toggle fullscreen</span>
                        <span class="icon-on"><i class="ri-fullscreen-exit-line fs-16"></i></span>
                        <span class="icon-off"><i class="ri-fullscreen-line fs-16"></i></span>
                    </button>
                </div>

                @php
                    $accountUser = match ($area) {
                        'admin' => auth('admin')->user(),
                        'shop' => auth('web')->user(),
                        default => null,
                    };
                @endphp
                @if ($accountUser)
                    <div class="dropdown profile-dropdown features-dropdown">
                        <button type="button" class="btn profile-btn shadow-none px-0 hstack gap-0 gap-sm-3" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="avatar-item avatar avatar-title bg-primary-subtle text-primary fw-semibold">
                                {{ str($accountUser->name)->substr(0, 1)->upper() }}
                            </span>
                            <span class="d-none d-xl-block text-start">
                                <span class="h6 d-block fw-semibold mb-0">{{ $accountUser->name }}</span>
                                <span class="d-block fs-12 text-muted">
                                    {{ $area === 'admin' ? 'Super Admin' : ($accountUser->primaryRole()?->name ?? 'Staff') }}
                                </span>
                            </span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end">
                            <span class="dropdown-header fs-12 text-truncate">{{ $accountUser->email }}</span>
                            @if ($area === 'shop')
                                <a class="dropdown-item" href="{{ route('shop.account') }}" wire:navigate>
                                    <i class="ri-user-settings-line me-2"></i>My account
                                </a>
                            @endif
                            <div class="dropdown-divider"></div>
                            @if ($area === 'shop' && \App\Support\Impersonation::active())
                                <form method="POST" action="{{ route('shop.impersonation.leave') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-warning">
                                        <i class="ri-arrow-go-back-line me-2"></i>End support session
                                    </button>
                                </form>
                            @else
                                <form method="POST" action="{{ $area === 'admin' ? route('admin.logout') : route('shop.logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="ri-logout-box-r-line me-2"></i>Sign out
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

        </div>
    </div>
</header>
