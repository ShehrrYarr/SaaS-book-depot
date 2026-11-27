@php
    // Whole-number ticks on the shops axis: up to 5 shops one per tick, then multiples of 5.
    $mostShops = max(1, max($monthly['shops']));
    $shopsAxis = $mostShops <= 5 ? $mostShops : (int) ceil($mostShops / 5) * 5;
@endphp
<div>
    <x-page-header title="Platform dashboard" :breadcrumbs="['Super Admin' => route('admin.dashboard'), 'Dashboard' => null]">
        <x-slot:actions>
            <a href="{{ route('admin.shops.create') }}" wire:navigate class="btn btn-sm btn-primary">
                <i class="ri-add-line me-1"></i>New shop
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4 mb-4">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Shops" :value="number_format($stats['total'])" icon="ri-store-2-line" color="primary"
                         hint="All shops" :href="route('admin.shops.index')" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Active / on trial" :value="$stats['active'].' / '.$stats['trial']" icon="ri-checkbox-circle-line" color="success"
                         hint="Paying, and trying it out" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Suspended / expired" :value="$stats['suspended'].' / '.$stats['expired']" icon="ri-forbid-2-line" color="danger"
                         hint="Staff can’t sign in" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="'Ending within '.\App\Models\Shop::EXPIRY_WARNING_DAYS.' days'" :value="$stats['expiring']" icon="ri-time-line" color="warning"
                         hint="Their staff see a renewal banner" />
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Invoices today" :value="number_format($usage['invoices_today'])" icon="ri-file-list-3-line" color="primary" hint="Across every shop, voids not counted" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Invoices this month" :value="number_format($usage['invoices_month'])" icon="ri-calendar-check-line" color="info"
                         :hint="$usage['selling_month'].' '.Str::plural('shop', $usage['selling_month']).' selling this month'" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Shops selling this week" :value="$usage['active_week'].' / '.$stats['total']" icon="ri-pulse-line" color="success" hint="Made a sale in the last 7 days" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Staff accounts" :value="number_format($stats['staff'])" icon="ri-team-line" color="secondary" hint="Across every shop" />
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card card-h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0">Invoices per month, every shop</h5>
                </div>
                <div class="card-body">
                    <div wire:ignore x-data="apexChart({
                        chart: { type: 'line', height: 280 },
                        series: [
                            { name: 'Invoices', type: 'column', data: @js($monthly['invoices']) },
                            { name: 'Shops selling', type: 'line', data: @js($monthly['shops']) },
                        ],
                        stroke: { width: [0, 3], curve: 'smooth' },
                        xaxis: { categories: @js($monthly['labels']) },
                        yaxis: [
                            { title: { text: 'Invoices' }, labels: { formatter: (value) => Math.round(value).toLocaleString('en-PK') } },
                            { opposite: true, min: 0, max: @js($shopsAxis), tickAmount: @js(min($shopsAxis, 5)), title: { text: 'Shops' }, labels: { formatter: (value) => Math.round(value) } },
                        ],
                        colors: ['--bs-primary', '--bs-success'],
                        plotOptions: { bar: { borderRadius: 4, columnWidth: '45%' } },
                        legend: { position: 'top', horizontalAlign: 'right' },
                    })"></div>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card card-h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0">Busiest shops this month</h5>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        @forelse ($busiest as $row)
                            <li class="list-group-item hstack gap-3" wire:key="busy-{{ $row['shop']->id }}">
                                <x-shop-avatar :shop="$row['shop']" size="sm" />
                                <div class="flex-grow-1 text-truncate">
                                    <a href="{{ route('admin.shops.show', $row['shop']) }}" wire:navigate class="fw-semibold text-reset">{{ $row['shop']->name }}</a>
                                    <div class="fs-12 text-muted">Last sale {{ $row['last_sale']?->diffForHumans() ?? '—' }}</div>
                                </div>
                                <span class="fw-semibold text-nowrap">{{ number_format($row['invoices']) }} <span class="text-muted fw-normal fs-12">{{ Str::plural('invoice', $row['invoices']) }}</span></span>
                            </li>
                        @empty
                            <li class="list-group-item text-center text-muted py-6">No shop has sold anything this month yet.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card card-h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0">New shops per month</h5>
                </div>
                <div class="card-body">
                    <div wire:ignore x-data="apexChart({
                        chart: { type: 'bar', height: 280 },
                        series: [{ name: 'New shops', data: @js($growth['data']) }],
                        xaxis: { categories: @js($growth['labels']) },
                        yaxis: { labels: { formatter: (value) => Math.round(value) } },
                        colors: ['--bs-primary'],
                        plotOptions: { bar: { borderRadius: 4, columnWidth: '45%' } },
                    })"></div>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card card-h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0">Shops by status</h5>
                </div>
                <div class="card-body">
                    @if ($stats['total'] > 0)
                        <div wire:ignore x-data="apexChart({
                            chart: { type: 'donut', height: 280 },
                            series: @js([$stats['active'], $stats['trial'], $stats['suspended']]),
                            labels: ['Active', 'Trial', 'Suspended'],
                            colors: ['--bs-success', '--bs-info', '--bs-danger'],
                            legend: { position: 'bottom' },
                        })"></div>
                    @else
                        <p class="text-muted text-center py-6 mb-0">No shops yet.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-7">
            <div class="card card-h-100">
                <div class="card-header hstack">
                    <h5 class="card-title mb-0 flex-grow-1">Recently added shops</h5>
                    <a href="{{ route('admin.shops.index') }}" wire:navigate class="btn btn-sm btn-light">All shops</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <tbody>
                                @forelse ($recentShops as $shop)
                                    <tr wire:key="recent-{{ $shop->id }}">
                                        <td>
                                            <a href="{{ route('admin.shops.show', $shop) }}" wire:navigate class="hstack gap-3 text-reset">
                                                <x-shop-avatar :shop="$shop" size="sm" />
                                                <span>
                                                    <span class="d-block fw-semibold">{{ $shop->name }}</span>
                                                    <span class="d-block fs-12 text-muted">{{ $shop->city ?? '—' }} · {{ $shop->users_count }} staff</span>
                                                </span>
                                            </a>
                                        </td>
                                        <td><x-shop-status :shop="$shop" /></td>
                                        <td class="text-end text-muted fs-12 text-nowrap">{{ $shop->created_at->diffForHumans() }}</td>
                                    </tr>
                                @empty
                                    <tr><td class="text-center text-muted py-6">No shops yet. <a href="{{ route('admin.shops.create') }}" wire:navigate>Create the first one</a>.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card card-h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0">Subscriptions ending soon</h5>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        @forelse ($endingShops as $shop)
                            <li class="list-group-item hstack gap-3" wire:key="ending-{{ $shop->id }}">
                                <div class="flex-grow-1">
                                    <a href="{{ route('admin.shops.show', $shop) }}" wire:navigate class="fw-semibold text-reset">{{ $shop->name }}</a>
                                    <div class="fs-12 text-muted">{{ $shop->plan_name ?? 'No plan' }} · {{ $shop->expires_at->format('j M Y') }}</div>
                                </div>
                                <x-shop-status :shop="$shop" />
                            </li>
                        @empty
                            <li class="list-group-item text-center text-muted py-6">Nothing ends in the next 14 days.</li>
                        @endforelse
                    </ul>
                </div>
                <div class="card-footer fs-12 text-muted">
                    <i class="ri-information-line me-1"></i>The portal counts invoices; each shop’s sales figures stay with the shop.
                </div>
            </div>
        </div>
    </div>
</div>
