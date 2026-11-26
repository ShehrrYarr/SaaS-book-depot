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
                         :hint="$stats['staff'].' staff accounts across all shops'" />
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
                    <i class="ri-information-line me-1"></i>Platform sales and revenue appear here once shops start selling (Phase 4).
                </div>
            </div>
        </div>
    </div>
</div>
