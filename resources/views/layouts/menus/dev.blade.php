{{-- Sidebar menu for the local-only SPA playground (Phase 0). --}}
<ul class="main-menu" role="menu">
    <li class="menu-title" role="presentation">Playground</li>

    <li class="slide">
        <a href="{{ route('dev.playground') }}" class="side-menu__item" role="menuitem" wire:navigate data-active-exact>
            <span class="side_menu_icon"><i class="ri-dashboard-line"></i></span>
            <span class="side-menu__label">Dashboard &amp; charts</span>
        </a>
    </li>

    <li class="slide">
        <a href="{{ route('dev.playground.forms') }}" class="side-menu__item" role="menuitem" wire:navigate>
            <span class="side_menu_icon"><i class="ri-input-method-line"></i></span>
            <span class="side-menu__label">Forms &amp; widgets</span>
        </a>
    </li>

    <li class="slide">
        <a href="{{ route('dev.playground.table') }}" class="side-menu__item" role="menuitem" wire:navigate>
            <span class="side_menu_icon"><i class="ri-table-line"></i></span>
            <span class="side-menu__label">Livewire table</span>
        </a>
    </li>

    <li class="slide">
        <a href="#!" class="side-menu__item" role="menuitem">
            <span class="side_menu_icon"><i class="ri-stack-line"></i></span>
            <span class="side-menu__label">Nested menu</span>
            <i class="ri-arrow-down-s-line side-menu__angle"></i>
        </a>
        <ul class="slide-menu" role="menu">
            <li class="slide">
                <a href="{{ route('dev.playground.nested', 'one') }}" class="side-menu__item" role="menuitem" wire:navigate>Nested page one</a>
            </li>
            <li class="slide">
                <a href="{{ route('dev.playground.nested', 'two') }}" class="side-menu__item" role="menuitem" wire:navigate>Nested page two</a>
            </li>
        </ul>
    </li>

    <li class="menu-title" role="presentation">Reference</li>

    <li class="slide">
        <a href="{{ route('dev.herozi') }}" class="side-menu__item" role="menuitem" target="_blank" rel="noopener">
            <span class="side_menu_icon"><i class="ri-palette-line"></i></span>
            <span class="side-menu__label">Herozi demo pages <i class="ri-external-link-line fs-12"></i></span>
        </a>
    </li>
</ul>
