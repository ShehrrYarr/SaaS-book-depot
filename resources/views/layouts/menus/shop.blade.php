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

    @canany(['pos.access', 'sales.view-all', 'shifts.manage', 'orders.manage'])
        <li class="menu-title" role="presentation">Selling</li>

        @can('pos.access')
            <li class="slide">
                <a href="{{ route('shop.pos') }}" class="side-menu__item" role="menuitem" wire:navigate>
                    <span class="side_menu_icon"><i class="ri-shopping-cart-2-line"></i></span>
                    <span class="side-menu__label">Point of sale</span>
                </a>
            </li>
        @endcan

        @canany(['pos.access', 'sales.view-all'])
            <li class="slide">
                <a href="{{ route('shop.sales.index') }}" class="side-menu__item" role="menuitem" wire:navigate>
                    <span class="side_menu_icon"><i class="ri-file-list-3-line"></i></span>
                    <span class="side-menu__label">Sales</span>
                </a>
            </li>

            <li class="slide">
                <a href="{{ route('shop.sale-returns.index') }}" class="side-menu__item" role="menuitem" wire:navigate>
                    <span class="side_menu_icon"><i class="ri-arrow-go-back-line"></i></span>
                    <span class="side-menu__label">Customer returns</span>
                </a>
            </li>
        @endcanany

        @canany(['pos.access', 'shifts.manage'])
            <li class="slide">
                <a href="{{ route('shop.shifts.index') }}" class="side-menu__item" role="menuitem" wire:navigate>
                    <span class="side_menu_icon"><i class="ri-safe-2-line"></i></span>
                    <span class="side-menu__label">Shifts</span>
                </a>
            </li>
        @endcanany

        @can('orders.manage')
            <li class="slide">
                <a href="{{ route('shop.orders.index') }}" class="side-menu__item" role="menuitem" wire:navigate>
                    <span class="side_menu_icon"><i class="ri-file-list-2-line"></i></span>
                    <span class="side-menu__label">School orders</span>
                </a>
            </li>

            <li class="slide">
                <a href="{{ route('shop.quotations.index') }}" class="side-menu__item" role="menuitem" wire:navigate>
                    <span class="side_menu_icon"><i class="ri-file-text-line"></i></span>
                    <span class="side-menu__label">Quotations</span>
                </a>
            </li>
        @endcan
    @endcanany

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

    @canany(['customers.view', 'payments.receive'])
        <li class="menu-title" role="presentation">Customers</li>

        @can('customers.view')
            <li class="slide">
                <a href="{{ route('shop.customers.index') }}" class="side-menu__item" role="menuitem" wire:navigate>
                    <span class="side_menu_icon"><i class="ri-user-3-line"></i></span>
                    <span class="side-menu__label">Customers</span>
                </a>
            </li>

            <li class="slide">
                <a href="{{ route('shop.schools.index') }}" class="side-menu__item" role="menuitem" wire:navigate>
                    <span class="side_menu_icon"><i class="ri-community-line"></i></span>
                    <span class="side-menu__label">Schools</span>
                </a>
            </li>
        @endcan

        <li class="slide">
            <a href="{{ route('shop.payments.index', ['kind' => 'customer']) }}" class="side-menu__item" role="menuitem" wire:navigate>
                <span class="side_menu_icon"><i class="ri-hand-coin-line"></i></span>
                <span class="side-menu__label">Payments received</span>
            </a>
        </li>
    @endcanany

    @can('suppliers.manage')
        <li class="menu-title" role="presentation">Purchasing</li>

        <li class="slide">
            <a href="{{ route('shop.purchases.index') }}" class="side-menu__item" role="menuitem" wire:navigate>
                <span class="side_menu_icon"><i class="ri-file-list-3-line"></i></span>
                <span class="side-menu__label">Purchase bills</span>
            </a>
        </li>

        <li class="slide">
            <a href="{{ route('shop.suppliers.index') }}" class="side-menu__item" role="menuitem" wire:navigate>
                <span class="side_menu_icon"><i class="ri-truck-line"></i></span>
                <span class="side-menu__label">Suppliers</span>
            </a>
        </li>

        <li class="slide">
            <a href="{{ route('shop.payments.index', ['kind' => 'supplier']) }}" class="side-menu__item" role="menuitem" wire:navigate>
                <span class="side_menu_icon"><i class="ri-send-plane-line"></i></span>
                <span class="side-menu__label">Supplier payments</span>
            </a>
        </li>

        <li class="slide">
            <a href="{{ route('shop.purchase-returns.index') }}" class="side-menu__item" role="menuitem" wire:navigate>
                <span class="side_menu_icon"><i class="ri-arrow-go-back-line"></i></span>
                <span class="side-menu__label">Returns to suppliers</span>
            </a>
        </li>
    @endcan

    @can('accounts.view')
        <li class="menu-title" role="presentation">Money</li>

        <li class="slide">
            <a href="{{ route('shop.accounts.index') }}" class="side-menu__item" role="menuitem" wire:navigate>
                <span class="side_menu_icon"><i class="ri-bank-line"></i></span>
                <span class="side-menu__label">Cash &amp; bank</span>
            </a>
        </li>

        <li class="slide">
            <a href="{{ route('shop.transfers.index') }}" class="side-menu__item" role="menuitem" wire:navigate>
                <span class="side_menu_icon"><i class="ri-arrow-left-right-line"></i></span>
                <span class="side-menu__label">Transfers</span>
            </a>
        </li>

        <li class="slide">
            <a href="{{ route('shop.expenses.index') }}" class="side-menu__item" role="menuitem" wire:navigate>
                <span class="side_menu_icon"><i class="ri-receipt-line"></i></span>
                <span class="side-menu__label">Expenses</span>
            </a>
        </li>
    @endcan

    @canany(\App\Livewire\Shop\Reports\Index::PERMISSIONS)
        <li class="menu-title" role="presentation">Reports</li>

        <li class="slide">
            <a href="{{ route('shop.reports.index') }}" class="side-menu__item" role="menuitem" wire:navigate data-active-exact>
                <span class="side_menu_icon"><i class="ri-bar-chart-2-line"></i></span>
                <span class="side-menu__label">All reports</span>
            </a>
        </li>

        @can('reports.view')
            <li class="slide">
                <a href="{{ route('shop.reports.sales') }}" class="side-menu__item" role="menuitem" wire:navigate>
                    <span class="side_menu_icon"><i class="ri-line-chart-line"></i></span>
                    <span class="side-menu__label">Sales summary</span>
                </a>
            </li>
        @endcan

        @can('reports.financial')
            <li class="slide">
                <a href="{{ route('shop.reports.profit') }}" class="side-menu__item" role="menuitem" wire:navigate>
                    <span class="side_menu_icon"><i class="ri-funds-line"></i></span>
                    <span class="side-menu__label">Profit &amp; loss</span>
                </a>
            </li>
        @endcan
    @endcanany

    @canany(['users.manage', 'roles.manage', 'settings.manage', 'audit.view'])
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
                <a href="{{ route('shop.settings') }}" class="side-menu__item" role="menuitem" wire:navigate data-active-exact>
                    <span class="side_menu_icon"><i class="ri-store-3-line"></i></span>
                    <span class="side-menu__label">Shop settings</span>
                </a>
            </li>

            <li class="slide">
                <a href="{{ route('shop.settings.printing') }}" class="side-menu__item" role="menuitem" wire:navigate>
                    <span class="side_menu_icon"><i class="ri-printer-line"></i></span>
                    <span class="side-menu__label">Print &amp; invoices</span>
                </a>
            </li>
        @endcan

        @can('audit.view')
            <li class="slide">
                <a href="{{ route('shop.activity') }}" class="side-menu__item" role="menuitem" wire:navigate>
                    <span class="side_menu_icon"><i class="ri-history-line"></i></span>
                    <span class="side-menu__label">Activity log</span>
                </a>
            </li>
        @endcan
    @endcanany
</ul>
