{{--
    Sidebar menu for a shop's app. Items appear as their modules are built
    (catalog in Phase 2, accounts in Phase 3, POS in Phase 4…) and only for
    staff whose role allows them.
--}}
<ul class="main-menu" role="menu">
    <li class="menu-title" role="presentation">{{ $currentShop->name }}</li>

    <li class="slide">
        <a href="{{ route('shop.dashboard') }}" class="side-menu__item" role="menuitem" wire:navigate data-active-exact>
            <span class="side_menu_icon"><i class="ri-dashboard-line"></i></span>
            <span class="side-menu__label">Dashboard</span>
        </a>
    </li>

    @canany(['users.manage', 'roles.manage', 'settings.manage'])
        <li class="menu-title" role="presentation">Administration</li>

        @can('users.manage')
            <li class="slide">
                <a href="{{ route('shop.staff.index') }}" class="side-menu__item" role="menuitem" wire:navigate>
                    <span class="side_menu_icon"><i class="ri-team-line"></i></span>
                    <span class="side-menu__label">Staff</span>
                </a>
            </li>
        @endcan

        @can('roles.manage')
            <li class="slide">
                <a href="{{ route('shop.roles.index') }}" class="side-menu__item" role="menuitem" wire:navigate>
                    <span class="side_menu_icon"><i class="ri-shield-user-line"></i></span>
                    <span class="side-menu__label">Roles &amp; permissions</span>
                </a>
            </li>
        @endcan

        @can('settings.manage')
            <li class="slide">
                <a href="{{ route('shop.settings') }}" class="side-menu__item" role="menuitem" wire:navigate>
                    <span class="side_menu_icon"><i class="ri-store-3-line"></i></span>
                    <span class="side-menu__label">Shop settings</span>
                </a>
            </li>
        @endcan
    @endcanany
</ul>
