{{--
    Sidebar: the desktop sidebar plus the off-canvas copy used on small
    screens. Both include the same menu (resources/views/layouts/menus/{area}).
    spa.js toggles submenus and highlights the active link after each
    wire:navigate. Don't give the menu <ul> the id "all-menu-items": Herozi's
    layout.js would then rebuild the menu's HTML and drop its listeners.
--}}
<aside class="app-sidebar">
    <div class="app-sidebar-logo px-6 justify-content-center align-items-center">
        <a href="{{ $homeUrl }}" wire:navigate>
            @include('layouts.partials.brand')
        </a>
    </div>
    <nav class="app-sidebar-menu nav nav-pills flex-column fs-6" id="sidebarMenu" aria-label="Main navigation">
        @include('layouts.menus.'.$area)
    </nav>
</aside>
<div class="horizontal-overlay"></div>

<div class="offcanvas offcanvas-md offcanvas-start small-screen-sidebar" data-bs-scroll="true" tabindex="-1" id="smallScreenSidebar" aria-label="Main navigation">
    <div class="offcanvas-header hstack border-bottom">
        <div class="app-sidebar-logo">
            <a href="{{ $homeUrl }}" wire:navigate>
                @include('layouts.partials.brand')
            </a>
        </div>
        <button type="button" class="btn-close bg-transparent" data-bs-dismiss="offcanvas" aria-label="Close menu">
            <i class="ri-close-line"></i>
        </button>
    </div>
    <div class="offcanvas-body p-0">
        <aside class="app-sidebar">
            <nav class="app-sidebar-menu nav nav-pills flex-column fs-6" aria-label="Main navigation">
                @include('layouts.menus.'.$area)
            </nav>
        </aside>
    </div>
</div>
