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
            <h5 class="fw-semibold">Sales, stock and cash figures will appear here</h5>
            <p class="text-muted mb-0">Once your catalog and point of sale are set up, this page shows today’s sales, cash in hand, bank balances and low-stock items.</p>
        </div>
    </div>
</div>
