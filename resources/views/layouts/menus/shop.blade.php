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

    @can('products.view')
        <li class="menu-title" role="presentation">Catalog &amp; stock</li>

        <li class="slide">
            <a href="{{ route('shop.products.index') }}" class="side-menu__item" role="menuitem" wire:navigate>
                <span class="side_menu_icon"><i class="ri-book-2-line"></i></span>
                <span class="side-menu__label">Products</span>
            </a>
        </li>

        <li class="slide">
            <a href="{{ route('shop.stock.index') }}" class="side-menu__item" role="menuitem" wire:navigate>
                <span class="side_menu_icon"><i class="ri-stack-line"></i></span>
                <span class="side-menu__label">Stock levels</span>
            </a>
        </li>

        @can('stock.adjust')
            <li class="slide">
                <a href="{{ route('shop.adjustments.index') }}" class="side-menu__item" role="menuitem" wire:navigate>
                    <span class="side_menu_icon"><i class="ri-scales-3-line"></i></span>
                    <span class="side-menu__label">Adjustments</span>
                </a>
            </li>
        @endcan

        <li class="slide">
            <a href="{{ route('shop.class-sets.index') }}" class="side-menu__item" role="menuitem" wire:navigate>
                <span class="side_menu_icon"><i class="ri-git-repository-line"></i></span>
                <span class="side-menu__label">Class sets</span>
            </a>
        </li>

        <li class="slide">
            <a href="{{ route('shop.labels.index') }}" class="side-menu__item" role="menuitem" wire:navigate>
                <span class="side_menu_icon"><i class="ri-barcode-box-line"></i></span>
                <span class="side-menu__label">Print labels</span>
            </a>
        </li>

        @canany(['products.manage', 'products.import'])
            <li class="slide">
                <a href="#!" class="side-menu__item" role="menuitem">
                    <span class="side_menu_icon"><i class="ri-settings-4-line"></i></span>
                    <span class="side-menu__label">Catalog setup</span>
                    <i class="ri-arrow-down-s-line side-menu__angle"></i>
                </a>
                <ul class="slide-menu" role="menu">
                    @can('products.manage')
                        <li class="slide"><a href="{{ route('shop.categories.index') }}" class="side-menu__item" role="menuitem" wire:navigate>Categories</a></li>
                        <li class="slide"><a href="{{ route('shop.catalog.setup') }}" class="side-menu__item" role="menuitem" wire:navigate>Publishers, units &amp; classes</a></li>
                    @endcan
                    @can('products.import')
                        <li class="slide"><a href="{{ route('shop.products.import') }}" class="side-menu__item" role="menuitem" wire:navigate>Import from Excel</a></li>
                    @endcan
                </ul>
            </li>
        @endcanany
    @endcan

    @can('customers.view')
        <li class="menu-title" role="presentation">Customers</li>

        <li class="slide">
            <a href="{{ route('shop.schools.index') }}" class="side-menu__item" role="menuitem" wire:navigate>
                <span class="side_menu_icon"><i class="ri-community-line"></i></span>
                <span class="side-menu__label">Schools</span>
            </a>
        </li>
    @endcan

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
