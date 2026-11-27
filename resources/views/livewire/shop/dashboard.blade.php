@php
    $kpis = [];
    if ($selling) {
        $kpis[] = ['label' => $selling['mine'] ? 'Your sales today' : 'Sales today', 'value' => money($selling['today']), 'icon' => 'ri-shopping-bag-3-line', 'color' => 'primary',
            'hint' => number_format($selling['count']).' '.Str::plural('invoice', $selling['count']).(Decimal::isZero($selling['returns']) ? '' : ', after '.money($selling['returns']).' returned'),
            'href' => route('shop.sales.index', ['from' => today()->format('d/m/Y')])];
    }
    if ($month) {
        $kpis[] = ['label' => 'Sales this month', 'value' => money($month['net']), 'icon' => 'ri-calendar-check-line', 'color' => 'info',
            'hint' => $month['change'] === null ? number_format($month['invoices']).' invoices, after returns' : (Decimal::isNegative($month['change']) ? '' : '+').$month['change'].'% on the same days last month',
            'href' => auth('web')->user()->can('reports.view') ? route('shop.reports.sales') : null];
        if ($month['profit']) {
            $kpis[] = ['label' => 'Gross profit this month', 'value' => money($month['profit']['profit']), 'icon' => 'ri-funds-line',
                'color' => Decimal::isNegative($month['profit']['profit']) ? 'danger' : 'success',
                'hint' => $month['profit']['margin'] === null ? 'Profit & loss' : $month['profit']['margin'].'% margin · Profit & loss', 'href' => route('shop.reports.profit')];
        }
    }
    if ($selling && auth('web')->user()->can('pos.access')) {
        $kpis[] = ['label' => 'Your shift', 'value' => $selling['shift'] ? $selling['shift']->title().' open' : 'Not open', 'icon' => 'ri-safe-2-line',
            'color' => $selling['shift'] ? 'success' : 'secondary',
            'hint' => $selling['shift'] ? 'Since '.$selling['shift']->opened_at->format('g:i a') : 'Open the till to start', 'href' => route('shop.pos')];
    }
    if ($selling && $selling['orders'] !== null) {
        $kpis[] = ['label' => 'School orders to deliver', 'value' => number_format($selling['orders']), 'icon' => 'ri-file-list-2-line', 'color' => 'warning', 'hint' => 'Sales orders', 'href' => route('shop.orders.index')];
    }
    $kpis = array_slice($kpis, 0, 4);
@endphp
<div>
    <x-page-header title="Dashboard" :breadcrumbs="[$shop->name => route('shop.dashboard'), 'Dashboard' => null]">
        @canany(\App\Livewire\Shop\Reports\Index::PERMISSIONS)
            <x-slot:actions>
                <a href="{{ route('shop.reports.index') }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-bar-chart-2-line me-1"></i>Reports</a>
                @can('pos.access')
                    <a href="{{ route('shop.pos') }}" wire:navigate class="btn btn-sm btn-primary"><i class="ri-shopping-cart-2-line me-1"></i>Point of sale</a>
                @endcan
            </x-slot:actions>
        @endcanany
    </x-page-header>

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

    @if ($kpis)
        <div class="row g-4">
            @foreach ($kpis as $kpi)
                <div class="col-sm-6 col-xl-3">
                    <x-stat-card :label="$kpi['label']" :value="$kpi['value']" :icon="$kpi['icon']" :color="$kpi['color']" :hint="$kpi['hint']" :href="$kpi['href']" />
                </div>
            @endforeach
        </div>
    @endif

    @if ($month)
        <div class="row g-4">
            <div class="col-xl-8">
                <div class="card card-h-100">
                    <div class="card-header hstack">
                        <h5 class="card-title mb-0 flex-grow-1">Sales, last 30 days</h5>
                        <span class="text-muted fs-12">After returns, GST included</span>
                    </div>
                    <div class="card-body">
                        <div wire:ignore x-data="apexChart({
                            chart: { type: 'area', height: 280 },
                            series: [{ name: 'Net sales', data: @js($month['chart']['net']) }],
                            xaxis: { categories: @js($month['chart']['labels']), tickAmount: 10, labels: { rotate: 0 } },
                            yaxis: { labels: { formatter: (value) => 'Rs. ' + Math.round(value).toLocaleString('en-PK') } },
                            tooltip: { y: { formatter: (value) => 'Rs. ' + value.toLocaleString('en-PK', { maximumFractionDigits: 2 }) } },
                            stroke: { curve: 'smooth', width: 2 },
                            fill: { type: 'gradient', gradient: { opacityFrom: 0.35, opacityTo: 0.05 } },
                            colors: ['--bs-primary'],
                        })"></div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card card-h-100">
                    <div class="card-header"><h5 class="card-title mb-0">How this month’s sales were paid</h5></div>
                    <div class="card-body">
                        @if ($month['mix']->isNotEmpty())
                            <div wire:ignore x-data="apexChart({
                                chart: { type: 'donut', height: 280 },
                                series: @js($month['mix']->pluck('value')),
                                labels: @js($month['mix']->pluck('label')),
                                colors: ['--bs-success', '--bs-primary', '--bs-info', '--bs-warning'],
                                legend: { position: 'bottom' },
                                tooltip: { y: { formatter: (value) => 'Rs. ' + value.toLocaleString('en-PK', { maximumFractionDigits: 2 }) } },
                            })"></div>
                        @else
                            <p class="text-muted text-center py-6 mb-0">No sales yet this month.</p>
                        @endif
                    </div>
                </div>
            </div>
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
                                 :hint="auth('web')->user()->can('reports.financial') ? 'Aging report' : 'See who owes'"
                                 :href="auth('web')->user()->can('reports.financial') ? route('shop.reports.aging', 'receivable') : route('shop.customers.index', ['owing' => 1, 'sort' => 'balance', 'direction' => 'desc'])" />
                </div>
            @endisset
            @isset($money['payable'])
                <div class="col-sm-6 col-xl-3">
                    <x-stat-card label="You owe suppliers" :value="money($money['payable'])" icon="ri-truck-line" color="danger"
                                 :hint="auth('web')->user()->can('reports.financial') ? 'Aging report' : 'See suppliers'"
                                 :href="auth('web')->user()->can('reports.financial') ? route('shop.reports.aging', 'payable') : route('shop.suppliers.index', ['owed' => 1, 'sort' => 'balance', 'direction' => 'desc'])" />
                </div>
            @endisset
        </div>
    @endif

    @if (($month && $month['top'] !== null) || $debtors !== null || $recent !== null)
        <div class="row g-4">
            @if ($month && $month['top'] !== null)
                <div class="col-xl-4">
                    <div class="card card-h-100">
                        <div class="card-header hstack">
                            <h5 class="card-title mb-0 flex-grow-1">Best sellers this month</h5>
                            <a href="{{ route('shop.reports.items') }}" wire:navigate class="btn btn-sm btn-light">All items</a>
                        </div>
                        <ul class="list-group list-group-flush">
                            @forelse ($month['top'] as $item)
                                <li class="list-group-item hstack gap-3 fs-13" wire:key="top-{{ $item->id }}">
                                    <div class="flex-grow-1 text-truncate">
                                        <a href="{{ route('shop.products.show', $item->id) }}" wire:navigate class="fw-semibold text-reset">{{ $item->name }}</a>
                                        <div class="text-muted fs-12">{{ qty(Decimal::sub($item->sold, $item->returned)) }} {{ $item->unit }} sold</div>
                                    </div>
                                    <div class="text-end text-nowrap">
                                        <div class="fw-semibold">{{ money($item->revenue) }}</div>
                                        @if ($item->margin !== null) <div class="text-success fs-12">{{ $item->margin }}% margin</div> @endif
                                    </div>
                                </li>
                            @empty
                                <li class="list-group-item text-center text-muted py-6">Nothing sold yet this month.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            @endif
            @if ($debtors !== null)
                <div class="col-xl-4">
                    <div class="card card-h-100">
                        <div class="card-header hstack">
                            <h5 class="card-title mb-0 flex-grow-1">Who owes the most</h5>
                            <a href="{{ auth('web')->user()->can('reports.financial') ? route('shop.reports.aging', 'receivable') : route('shop.customers.index', ['owing' => 1, 'sort' => 'balance', 'direction' => 'desc']) }}" wire:navigate class="btn btn-sm btn-light">See all</a>
                        </div>
                        <ul class="list-group list-group-flush">
                            @forelse ($debtors as $customer)
                                <li class="list-group-item hstack gap-3 fs-13" wire:key="debtor-{{ $customer->id }}">
                                    <div class="flex-grow-1 text-truncate">
                                        <a href="{{ route('shop.customers.show', $customer) }}" wire:navigate class="fw-semibold text-reset">{{ $customer->name }}</a>
                                        <div class="text-muted fs-12">
                                            {{ $customer->isSchool() ? 'School' : 'Customer' }}
                                            @if ($customer->isOverCreditLimit()) · <span class="text-danger">over limit</span> @endif
                                        </div>
                                    </div>
                                    <div class="fw-semibold text-nowrap">{{ money($customer->balance) }}</div>
                                </li>
                            @empty
                                <li class="list-group-item text-center text-muted py-6">No one owes the shop anything.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            @endif
            @if ($recent !== null)
                <div class="col-xl-4">
                    <div class="card card-h-100">
                        <div class="card-header hstack">
                            <h5 class="card-title mb-0 flex-grow-1">{{ auth('web')->user()->can('sales.view-all') ? 'Latest sales' : 'Your latest sales' }}</h5>
                            <a href="{{ route('shop.sales.index') }}" wire:navigate class="btn btn-sm btn-light">All sales</a>
                        </div>
                        <ul class="list-group list-group-flush">
                            @forelse ($recent as $sale)
                                <li class="list-group-item hstack gap-3 fs-13" wire:key="recent-{{ $sale->id }}">
                                    <div class="flex-grow-1 text-truncate">
                                        <a href="{{ route('shop.sales.show', $sale) }}" wire:navigate class="fw-semibold font-monospace">{{ $sale->number }}</a>
                                        @if ($sale->isVoided()) <span class="badge bg-danger-subtle text-danger ms-1">Void</span> @endif
                                        <div class="text-muted fs-12 text-truncate">{{ $sale->customer->is_walk_in ? 'Walk-in' : $sale->customer->name }} · {{ $sale->created_at->diffForHumans() }}</div>
                                    </div>
                                    <div @class(['fw-semibold text-nowrap', 'text-decoration-line-through text-muted' => $sale->isVoided()])>{{ money($sale->total) }}</div>
                                </li>
                            @empty
                                <li class="list-group-item text-center text-muted py-6">No sales yet.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            @endif
        </div>
    @endif

    @if ($stock)
        <div class="row g-4">
            <div class="col-sm-6 col-xl-3">
                <x-stat-card label="Items in the catalog" :value="number_format($stock['products'])" icon="ri-book-2-line" color="primary"
                             hint="View products" :href="route('shop.products.index')" />
            </div>
            @if ($stock['value'] !== null)
                <div class="col-sm-6 col-xl-3">
                    <x-stat-card label="Stock value at cost" :value="money($stock['value'])" icon="ri-stack-line" color="info"
                                 hint="Stock valuation" :href="route('shop.reports.valuation')" />
                </div>
            @endif
            <div class="col-sm-6 col-xl-3">
                <x-stat-card label="Low stock" :value="number_format($stock['low'])" icon="ri-error-warning-line" color="warning"
                             hint="See what to reorder" :href="auth('web')->user()->can('reports.view') ? route('shop.reports.reorder', ['show' => 'low']) : route('shop.stock.index', ['show' => 'low'])" />
            </div>
            <div class="col-sm-6 col-xl-3">
                <x-stat-card label="Out of stock" :value="number_format($stock['out'])" icon="ri-close-circle-line" color="danger"
                             hint="See which items" :href="auth('web')->user()->can('reports.view') ? route('shop.reports.reorder', ['show' => 'out']) : route('shop.stock.index', ['show' => 'out'])" />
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
</div>
