<div>
    <x-page-header title="Sales summary" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Reports' => route('shop.reports.index'), 'Sales summary' => null]">
        <x-slot:actions>@include('livewire.shop.reports.partials.actions')</x-slot:actions>
    </x-page-header>
    <p class="d-none d-print-block text-muted">{{ $currentShop->name }} · {{ $range->label() }}</p>

    <div class="card d-print-none">
        <div class="card-body hstack flex-wrap gap-3 py-3">
            @include('livewire.shop.reports.partials.period')
            <div class="ms-auto btn-group" role="group" aria-label="Group by">
                <button type="button" wire:click="$set('by', 'date')" @class(['btn btn-sm', 'btn-primary' => $by === 'date', 'btn-light' => $by !== 'date'])>By date</button>
                <button type="button" wire:click="$set('by', 'customer')" @class(['btn btn-sm', 'btn-primary' => $by === 'customer', 'btn-light' => $by !== 'customer'])>By customer</button>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-1">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Net sales" :value="money($totals['net'])" icon="ri-shopping-bag-3-line" color="primary"
                         :hint="$change === null ? 'After returns, GST included' : (Decimal::isNegative($change) ? '' : '+').$change.'% on the '.$range->days().' days before'" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Invoices" :value="number_format($totals['invoices'])" icon="ri-file-list-3-line" color="info"
                         :hint="'Average '.money($totals['average'])" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Returns" :value="money($totals['returns'])" icon="ri-arrow-go-back-line" color="warning"
                         :hint="number_format($totals['returns_count']).' '.Str::plural('return', $totals['returns_count'])" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Discounts given" :value="money($totals['discounts'])" icon="ri-percent-line" color="danger"
                         :hint="Decimal::isZero($totals['tax']) ? 'No GST charged' : money($totals['tax']).' GST in net sales'" />
        </div>
    </div>

    @if ($by === 'date')
        <div class="card">
            <div class="card-header hstack gap-3">
                <h5 class="card-title mb-0 flex-grow-1">{{ $grouping === 'month' ? 'Sales by month' : 'Sales by day' }}</h5>
                <select class="form-select form-select-sm w-auto d-print-none" wire:model.live="group" aria-label="Group by">
                    <option value="auto">Group automatically</option>
                    <option value="day">By day</option>
                    <option value="month">By month</option>
                </select>
            </div>
            <div class="card-body">
                <div wire:ignore wire:key="sales-chart-{{ md5(json_encode($chart)) }}" x-data="apexChart({
                    chart: { type: 'bar', height: 300, stacked: false },
                    series: [
                        { name: 'Sales', data: @js($chart['sales']) },
                        { name: 'Returns', data: @js($chart['returns']) },
                    ],
                    xaxis: { categories: @js($chart['labels']), labels: { rotate: -45, hideOverlappingLabels: true } },
                    yaxis: { labels: { formatter: (value) => 'Rs. ' + Math.round(value).toLocaleString('en-PK') } },
                    tooltip: { y: { formatter: (value) => 'Rs. ' + value.toLocaleString('en-PK', { maximumFractionDigits: 2 }) } },
                    colors: ['--bs-primary', '--bs-warning'],
                    plotOptions: { bar: { borderRadius: 3, columnWidth: '60%' } },
                    legend: { position: 'top', horizontalAlign: 'right' },
                })"></div>
            </div>
            <div class="card-body p-0 border-top">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr class="fs-13">
                                <th scope="col" class="ps-4">{{ $grouping === 'month' ? 'Month' : 'Day' }}</th>
                                <th scope="col" class="text-end">Invoices</th>
                                <th scope="col" class="text-end">Sales</th>
                                <th scope="col" class="text-end">Returns</th>
                                <th scope="col" class="text-end">Net sales</th>
                                <th scope="col" class="text-end pe-4">GST</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr wire:key="day-{{ $row['key'] }}" @class(['fs-13', 'text-muted' => $row['invoices'] === 0 && Decimal::isZero($row['returns'])])>
                                    <td class="ps-4 text-nowrap">
                                        @if ($grouping === 'day' && $row['invoices'] > 0)
                                            @php($day = \Illuminate\Support\Carbon::parse($row['key'])->format('d/m/Y'))
                                            <a href="{{ route('shop.sales.index', ['from' => $day, 'to' => $day]) }}" wire:navigate>{{ $row['label'] }}</a>
                                        @else
                                            {{ $row['label'] }}
                                        @endif
                                    </td>
                                    <td class="text-end">{{ $row['invoices'] ?: '' }}</td>
                                    <td class="text-end text-nowrap">{{ Decimal::isZero($row['sales']) ? '' : money($row['sales']) }}</td>
                                    <td class="text-end text-nowrap text-warning">{{ Decimal::isZero($row['returns']) ? '' : money($row['returns']) }}</td>
                                    <td class="text-end text-nowrap fw-semibold">{{ Decimal::isZero($row['net']) && $row['invoices'] === 0 ? '—' : money($row['net']) }}</td>
                                    <td class="text-end text-nowrap pe-4">{{ Decimal::isZero($row['tax']) ? '' : money($row['tax']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light fw-semibold">
                            <tr class="fs-13">
                                <td class="ps-4">Total</td>
                                <td class="text-end">{{ number_format($totals['invoices']) }}</td>
                                <td class="text-end text-nowrap">{{ money($totals['sales']) }}</td>
                                <td class="text-end text-nowrap">{{ money($totals['returns']) }}</td>
                                <td class="text-end text-nowrap">{{ money($totals['net']) }}</td>
                                <td class="text-end text-nowrap pe-4">{{ money($totals['tax']) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    @else
        <div class="card">
            <div class="card-header hstack flex-wrap gap-3 d-print-none">
                <div class="form-icon flex-grow-1" style="max-width: 18rem">
                    <input type="search" class="form-control form-control-icon" placeholder="Name or phone" aria-label="Search customers" wire:model.live.debounce.300ms="search">
                    <i class="ri-search-2-line text-muted"></i>
                </div>
                <select class="form-select w-auto" wire:model.live="type" aria-label="Customers or schools">
                    <option value="">Customers and schools</option>
                    <option value="school">Schools only</option>
                    <option value="customer">Customers only</option>
                </select>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr class="fs-13">
                                <th scope="col" class="ps-4">Customer or school</th>
                                <th scope="col" class="text-end">Invoices</th>
                                <th scope="col" class="text-end">Sales</th>
                                <th scope="col" class="text-end">Returns</th>
                                <th scope="col" class="text-end">Net sales</th>
                                <th scope="col" class="text-end pe-4">Put on account</th>
                            </tr>
                        </thead>
                        <tbody wire:loading.class="opacity-50">
                            @forelse ($customers as $row)
                                @php($customer = $row['customer'])
                                <tr wire:key="customer-{{ $customer->id }}" class="fs-13">
                                    <td class="ps-4">
                                        @if ($customer->is_walk_in)
                                            <span class="fw-semibold">Walk-in customers</span>
                                        @elseif (auth('web')->user()->can('customers.view'))
                                            <a href="{{ route('shop.customers.show', $customer) }}" wire:navigate class="fw-semibold">{{ $customer->name }}</a>
                                        @else
                                            <span class="fw-semibold">{{ $customer->name }}</span>
                                        @endif
                                        @if ($customer->isSchool()) <span class="badge bg-info-subtle text-info ms-1">School</span> @endif
                                        @if ($customer->phone) <span class="d-block text-muted fs-12">{{ $customer->phone }}</span> @endif
                                    </td>
                                    <td class="text-end">{{ $row['invoices'] ?: '' }}</td>
                                    <td class="text-end text-nowrap">{{ money($row['sales']) }}</td>
                                    <td class="text-end text-nowrap text-warning">{{ Decimal::isZero($row['returns']) ? '' : money($row['returns']) }}</td>
                                    <td class="text-end text-nowrap fw-semibold">{{ money($row['net']) }}</td>
                                    <td class="text-end text-nowrap pe-4">{{ Decimal::isZero($row['credit']) ? '' : money($row['credit']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-6">No sales in this period{{ $search !== '' || $type !== '' ? ' match these filters' : '' }}.</td></tr>
                            @endforelse
                        </tbody>
                        @if ($customers->total() > 0)
                            <tfoot class="table-light fw-semibold">
                                <tr class="fs-13">
                                    <td class="ps-4">Total ({{ number_format($customers->total()) }})</td>
                                    <td class="text-end">{{ number_format($customerTotals['invoices']) }}</td>
                                    <td class="text-end text-nowrap">{{ money($customerTotals['sales']) }}</td>
                                    <td class="text-end text-nowrap">{{ money($customerTotals['returns']) }}</td>
                                    <td class="text-end text-nowrap">{{ money($customerTotals['net']) }}</td>
                                    <td class="text-end text-nowrap pe-4">{{ money($customerTotals['credit']) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
            @if ($customers->hasPages())
                <div class="card-footer d-print-none">{{ $customers->links() }}</div>
            @endif
        </div>
    @endif

    <p class="fs-12 text-muted"><i class="ri-information-line me-1"></i>Sales count on their invoice date and returns on the day they came back. Voided sales and returns aren’t counted. Amounts include GST.</p>
</div>
