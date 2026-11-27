<div>
    <x-page-header title="Dashboard" :breadcrumbs="[$shop->name => route('shop.dashboard'), 'Dashboard' => null]" />

    <div class="card">
        <div class="card-body p-6 hstack flex-wrap gap-4">
            <x-shop-avatar :shop="$shop" size="xl" />
            <div class="flex-grow-1">
                <h4 class="fw-semibold mb-1">Welcome, {{ $user->name }}</h4>
                <p class="text-muted mb-0">
                    {{ $role?->name ?? 'Staff' }} at {{ $shop->name }}
                    @if ($shop->city) · {{ $shop->city }} @endif
                </p>
            </div>
            <div class="text-end">
                <x-shop-status :shop="$shop" />
                <div class="fs-12 text-muted mt-1">
                    {{ $shop->plan_name ?? 'Plan' }}
                    @if ($shop->expires_at) · access until {{ $shop->expires_at->format('j M Y') }} @endif
                </div>
            </div>
        </div>
    </div>

    @if ($selling)
        <div class="row g-4">
            <div class="col-sm-6 col-xl-3">
                <x-stat-card :label="$selling['mine'] ? 'Your sales today' : 'Sales today'" :value="money($selling['today'])" icon="ri-shopping-bag-3-line" color="primary"
                             :hint="number_format($selling['count']).' '.Str::plural('invoice', $selling['count'])" :href="route('shop.sales.index', ['from' => today()->format('d/m/Y')])" />
            </div>
            @can('pos.access')
                <div class="col-sm-6 col-xl-3">
                    <x-stat-card label="Your shift" :value="$selling['shift'] ? $selling['shift']->title().' open' : 'Not open'" icon="ri-safe-2-line" :color="$selling['shift'] ? 'success' : 'secondary'"
                                 :hint="$selling['shift'] ? 'Since '.$selling['shift']->opened_at->format('g:i a') : 'Open the till to start'" :href="route('shop.pos')" />
                </div>
            @endcan
            @if ($selling['orders'] !== null)
                <div class="col-sm-6 col-xl-3">
                    <x-stat-card label="School orders to deliver" :value="number_format($selling['orders'])" icon="ri-file-list-2-line" color="info" hint="Sales orders" :href="route('shop.orders.index')" />
                </div>
            @endif
        </div>
    @endif

    @if ($money)
        <div class="row g-4">
            @isset($money['cash'])
                <div class="col-sm-6 col-xl-3">
                    <x-stat-card label="Cash in hand" :value="money($money['cash'])" icon="ri-money-dollar-box-line" color="success" hint="Cash & bank" :href="route('shop.accounts.index')" />
                </div>
                <div class="col-sm-6 col-xl-3">
                    <x-stat-card label="In the bank" :value="money($money['bank'])" icon="ri-bank-line" color="primary" hint="Cash & bank" :href="route('shop.accounts.index')" />
                </div>
            @endisset
            @isset($money['receivable'])
                <div class="col-sm-6 col-xl-3">
                    <x-stat-card label="Customers owe you" :value="money($money['receivable'])" icon="ri-hand-coin-line" color="warning"
                                 hint="See who owes" :href="route('shop.customers.index', ['owing' => 1, 'sort' => 'balance', 'direction' => 'desc'])" />
                </div>
            @endisset
            @isset($money['payable'])
                <div class="col-sm-6 col-xl-3">
                    <x-stat-card label="You owe suppliers" :value="money($money['payable'])" icon="ri-truck-line" color="danger"
                                 hint="See suppliers" :href="route('shop.suppliers.index', ['owed' => 1, 'sort' => 'balance', 'direction' => 'desc'])" />
                </div>
            @endisset
        </div>
    @endif

    @if ($stock)
        <div class="row g-4">
            <div class="col-md-4">
                <x-stat-card label="Items in the catalog" :value="number_format($stock['products'])" icon="ri-book-2-line" color="primary"
                             hint="View products" :href="route('shop.products.index')" />
            </div>
            <div class="col-md-4">
                <x-stat-card label="Low stock" :value="number_format($stock['low'])" icon="ri-error-warning-line" color="warning"
                             hint="See what to reorder" :href="route('shop.stock.index', ['show' => 'low'])" />
            </div>
            <div class="col-md-4">
                <x-stat-card label="Out of stock" :value="number_format($stock['out'])" icon="ri-close-circle-line" color="danger"
                             hint="See which items" :href="route('shop.stock.index', ['show' => 'out'])" />
            </div>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-md-4">
            <x-stat-card label="Active staff" :value="$staffCount" icon="ri-team-line" color="primary"
                         :hint="auth('web')->user()->can('users.manage') ? 'Manage staff' : null"
                         :href="auth('web')->user()->can('users.manage') ? route('shop.staff.index') : null" />
        </div>
        <div class="col-md-4">
            <x-stat-card label="Roles" :value="$roleCount" icon="ri-shield-user-line" color="info"
                         :hint="auth('web')->user()->can('roles.manage') ? 'Roles & permissions' : null"
                         :href="auth('web')->user()->can('roles.manage') ? route('shop.roles.index') : null" />
        </div>
        <div class="col-md-4">
            <x-stat-card label="Your discount limit" icon="ri-percent-line" color="success"
                         :value="$role?->max_discount_percent === null ? 'No limit' : rtrim(rtrim(number_format((float) $role->max_discount_percent, 2), '0'), '.').'%'"
                         hint="Set on your role by the shop admin" />
        </div>
    </div>

    <div class="card">
        <div class="card-body text-center py-8">
            <span class="avatar avatar-lg rounded-circle bg-light text-muted d-inline-flex align-items-center justify-content-center mb-3">
                <i class="ri-line-chart-line fs-3"></i>
            </span>
            <h5 class="fw-semibold">Sales figures will appear here</h5>
            <p class="text-muted mb-0">Once the point of sale is set up, this page shows today’s sales and how they were paid.</p>
        </div>
    </div>
</div>
