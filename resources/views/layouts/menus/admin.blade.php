{{-- Sidebar menu for the Super Admin portal. --}}
<ul class="main-menu" role="menu">
    <li class="menu-title" role="presentation">Platform</li>

    <li class="slide">
        <a href="{{ route('admin.dashboard') }}" class="side-menu__item" role="menuitem" wire:navigate data-active-exact>
            <span class="side_menu_icon"><i class="ri-dashboard-line"></i></span>
            <span class="side-menu__label">Dashboard</span>
        </a>
    </li>

    <li class="slide">
        <a href="{{ route('admin.shops.index') }}" class="side-menu__item" role="menuitem" wire:navigate>
            <span class="side_menu_icon"><i class="ri-store-2-line"></i></span>
            <span class="side-menu__label">Shops</span>
        </a>
    </li>

    <li class="slide">
        <a href="{{ route('admin.activity') }}" class="side-menu__item" role="menuitem" wire:navigate>
            <span class="side_menu_icon"><i class="ri-history-line"></i></span>
            <span class="side-menu__label">Activity</span>
        </a>
    </li>
</ul>
