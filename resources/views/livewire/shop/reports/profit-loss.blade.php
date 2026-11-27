@php
    $amount = fn (string $value, bool $subtract = false) => $subtract && ! Decimal::isZero($value) ? '('.money($value).')' : money($value);
@endphp
<div>
    <x-page-header title="Profit & loss" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Reports' => route('shop.reports.index'), 'Profit & loss' => null]">
        <x-slot:actions>@include('livewire.shop.reports.partials.actions')</x-slot:actions>
    </x-page-header>
    <p class="d-none d-print-block text-muted">{{ $currentShop->name }} · {{ $range->label() }}</p>

    <div class="card d-print-none">
        <div class="card-body hstack flex-wrap gap-3 py-3">
            @include('livewire.shop.reports.partials.period')
        </div>
    </div>

    <div class="row g-4 mb-1">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Revenue" :value="money($s['revenue'])" icon="ri-shopping-bag-3-line" color="primary" hint="Without GST, after returns" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Gross profit" :value="money($s['gross'])" icon="ri-funds-line" :color="Decimal::isNegative($s['gross']) ? 'danger' : 'success'"
                         :hint="$s['gross_margin'] === null ? 'No sales in this period' : $s['gross_margin'].'% of revenue'" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Expenses" :value="money($s['expenses_total'])" icon="ri-receipt-line" color="warning" :hint="count($s['expenses']).' '.Str::plural('category', count($s['expenses']))" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Net profit" :value="money($s['net'])" icon="ri-trophy-line" :color="Decimal::isNegative($s['net']) ? 'danger' : 'success'"
                         :hint="$s['net_margin'] === null ? 'After expenses and stock losses' : $s['net_margin'].'% of revenue'" />
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-6">
            <div class="card card-h-100">
                <div class="card-header"><h5 class="card-title mb-0">Statement · {{ $range->label() }}</h5></div>
                <div class="card-body p-0">
                    <table class="table align-middle mb-0 fs-13">
                        <tbody>
                            <tr><td class="ps-4">Sales <span class="text-muted">(without GST, after discounts)</span></td><td class="text-end pe-4">{{ money($s['sales']) }}</td></tr>
                            <tr><td class="ps-4">Less customer returns</td><td class="text-end pe-4 text-warning">{{ $amount($s['returns'], true) }}</td></tr>
                            <tr class="table-light fw-semibold"><td class="ps-4">Revenue</td><td class="text-end pe-4">{{ money($s['revenue']) }}</td></tr>
                            <tr>
                                <td class="ps-4">Less cost of goods sold
                                    @unless (Decimal::isZero($s['returns_cost']))
                                        <span class="d-block text-muted fs-12">{{ money($s['sales_cost']) }} sold, {{ money($s['returns_cost']) }} came back</span>
                                    @endunless
                                </td>
                                <td class="text-end pe-4">{{ $amount($s['cost'], true) }}</td>
                            </tr>
                            <tr class="table-light fw-semibold">
                                <td class="ps-4">Gross profit @if ($s['gross_margin'] !== null)<span class="text-muted fw-normal ms-1">{{ $s['gross_margin'] }}%</span>@endif</td>
                                <td class="text-end pe-4">{{ money($s['gross']) }}</td>
                            </tr>
                            @forelse ($s['expenses'] as $expense)
                                <tr><td class="ps-4">Less expense: {{ $expense['name'] }}</td><td class="text-end pe-4">{{ $amount($expense['amount'], true) }}</td></tr>
                            @empty
                                <tr><td class="ps-4 text-muted">No expenses recorded</td><td class="text-end pe-4 text-muted">{{ money(0) }}</td></tr>
                            @endforelse
                            @unless (Decimal::isZero($s['discounts_given']))
                                <tr><td class="ps-4">Less discounts given on customer payments</td><td class="text-end pe-4">{{ $amount($s['discounts_given'], true) }}</td></tr>
                            @endunless
                            @unless (Decimal::isZero($s['discounts_received']))
                                <tr><td class="ps-4">Add discounts received from suppliers</td><td class="text-end pe-4">{{ money($s['discounts_received']) }}</td></tr>
                            @endunless
                            @unless (Decimal::isZero($s['adjustments']))
                                <tr><td class="ps-4">Stock adjustments <span class="text-muted">(at cost)</span></td><td class="text-end pe-4">{{ Decimal::isNegative($s['adjustments']) ? $amount(Decimal::abs($s['adjustments']), true) : money($s['adjustments']) }}</td></tr>
                            @endunless
                            @unless (Decimal::isZero($s['write_offs']))
                                <tr><td class="ps-4">Less stock written off <span class="text-muted">(at cost)</span></td><td class="text-end pe-4">{{ $amount(Decimal::abs($s['write_offs']), true) }}</td></tr>
                            @endunless
                            <tr @class(['fw-semibold fs-14', 'table-success' => ! Decimal::isNegative($s['net']), 'table-danger' => Decimal::isNegative($s['net'])])>
                                <td class="ps-4">Net profit @if ($s['net_margin'] !== null)<span class="fw-normal ms-1">{{ $s['net_margin'] }}%</span>@endif</td>
                                <td class="text-end pe-4">{{ money($s['net']) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                @unless (Decimal::isZero($s['tax']))
                    <div class="card-footer fs-12 text-muted">GST charged on these sales, {{ money($s['tax']) }}, isn’t counted as income.</div>
                @endunless
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card card-h-100">
                <div class="card-header"><h5 class="card-title mb-0">Last six months</h5></div>
                <div class="card-body">
                    <div wire:ignore x-data="apexChart({
                        chart: { type: 'line', height: 320 },
                        series: [
                            { name: 'Revenue', type: 'column', data: @js($months->pluck('revenue')) },
                            { name: 'Gross profit', type: 'line', data: @js($months->pluck('gross')) },
                            { name: 'Net profit', type: 'line', data: @js($months->pluck('net')) },
                        ],
                        stroke: { width: [0, 3, 3], curve: 'smooth' },
                        xaxis: { categories: @js($months->pluck('label')) },
                        yaxis: { labels: { formatter: (value) => 'Rs. ' + Math.round(value).toLocaleString('en-PK') } },
                        tooltip: { shared: true, y: { formatter: (value) => 'Rs. ' + value.toLocaleString('en-PK', { maximumFractionDigits: 2 }) } },
                        colors: ['--bs-primary', '--bs-success', '--bs-warning'],
                        plotOptions: { bar: { borderRadius: 3, columnWidth: '45%' } },
                        legend: { position: 'top', horizontalAlign: 'right' },
                    })"></div>
                </div>
            </div>
        </div>
    </div>

    <p class="fs-12 text-muted"><i class="ri-information-line me-1"></i>Sales count on their invoice date and returns on the day they came back. Cost of goods is each item’s weighted-average cost when it was sold. Expenses, payment discounts and stock adjustments count on their own dates; voided documents aren’t counted. Purchases aren’t an expense: they become cost when the goods are sold.</p>
</div>
