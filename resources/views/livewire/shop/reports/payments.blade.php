<div>
    <x-page-header title="Payment methods" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Reports' => route('shop.reports.index'), 'Payment methods' => null]">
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
            <x-stat-card label="Sales" :value="money($summary['sales']['total'])" icon="ri-shopping-bag-3-line" color="primary" hint="Invoices in the period, GST included" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Paid at the till" :value="money($summary['sales']['paid'])" icon="ri-money-dollar-circle-line" color="success" hint="Cash (after change), card and bank" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Put on account" :value="money($summary['sales']['credit'])" icon="ri-hand-coin-line" color="warning" hint="Owed by customers and schools" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Net money in" :value="money($summary['money']['net'])" icon="ri-wallet-3-line" color="info" hint="Sales and payments received, less refunds" />
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card card-h-100">
                <div class="card-header"><h5 class="card-title mb-0">By method</h5></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr class="fs-13">
                                    <th scope="col" class="ps-4">Method</th>
                                    <th scope="col" class="text-end">Taken for sales</th>
                                    <th scope="col" class="text-end">Received on account</th>
                                    <th scope="col" class="text-end">Refunded</th>
                                    <th scope="col" class="text-end pe-4">Net money in</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($summary['methods'] as $key => $method)
                                    <tr class="fs-13" wire:key="method-{{ $key }}">
                                        <td class="ps-4 fw-semibold">{{ $method['label'] }}</td>
                                        <td class="text-end text-nowrap">{{ money($method['sales']) }}</td>
                                        <td class="text-end text-nowrap">{{ money($method['received']) }}</td>
                                        <td class="text-end text-nowrap text-warning">{{ Decimal::isZero($method['refunds']) ? '' : money($method['refunds']) }}</td>
                                        <td class="text-end text-nowrap fw-semibold pe-4">{{ money($method['net']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-light fw-semibold">
                                <tr class="fs-13">
                                    <td class="ps-4">Total money</td>
                                    <td class="text-end text-nowrap">{{ money($summary['money']['sales']) }}</td>
                                    <td class="text-end text-nowrap">{{ money($summary['money']['received']) }}</td>
                                    <td class="text-end text-nowrap">{{ money($summary['money']['refunds']) }}</td>
                                    <td class="text-end text-nowrap pe-4">{{ money($summary['money']['net']) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
                <div class="card-body border-top">
                    <h6 class="fs-13 fw-semibold mb-3">Sales not paid in money</h6>
                    <dl class="row mb-0 fs-13">
                        <dt class="col-sm-8 fw-normal text-muted">Put on customers’ and schools’ accounts</dt>
                        <dd class="col-sm-4 text-sm-end mb-2">{{ money($summary['sales']['credit']) }}</dd>
                        <dt class="col-sm-8 fw-normal text-muted">Paid with returned goods (exchanges)</dt>
                        <dd class="col-sm-4 text-sm-end mb-2">{{ money($summary['sales']['exchange']) }}</dd>
                        <dt class="col-sm-8 fw-normal text-muted">Returns taken off customers’ accounts instead of refunded</dt>
                        <dd class="col-sm-4 text-sm-end mb-0">{{ money($summary['returns']['credited']) }}</dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card card-h-100">
                <div class="card-header"><h5 class="card-title mb-0">How sales were paid</h5></div>
                <div class="card-body">
                    @if ($chart->isNotEmpty())
                        <div wire:ignore wire:key="pay-chart-{{ md5(json_encode($chart)) }}" x-data="apexChart({
                            chart: { type: 'donut', height: 300 },
                            series: @js($chart->pluck('value')),
                            labels: @js($chart->pluck('label')),
                            colors: ['--bs-success', '--bs-primary', '--bs-info', '--bs-warning', '--bs-secondary'],
                            legend: { position: 'bottom' },
                            tooltip: { y: { formatter: (value) => 'Rs. ' + value.toLocaleString('en-PK', { maximumFractionDigits: 2 }) } },
                        })"></div>
                    @else
                        <p class="text-muted text-center py-6 mb-0">No sales in this period.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h5 class="card-title mb-0">By account</h5></div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr class="fs-13">
                            <th scope="col" class="ps-4">Account</th>
                            <th scope="col" class="text-end">Taken for sales</th>
                            <th scope="col" class="text-end">Received on account</th>
                            <th scope="col" class="text-end">Refunded</th>
                            <th scope="col" class="text-end pe-4">Net money in</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($summary['accounts'] as $row)
                            <tr class="fs-13" wire:key="account-{{ $row['account']->id }}">
                                <td class="ps-4">
                                    @can('accounts.view')
                                        <a href="{{ route('shop.accounts.show', $row['account']) }}" wire:navigate class="fw-semibold">{{ $row['account']->name }}</a>
                                    @else
                                        <span class="fw-semibold">{{ $row['account']->name }}</span>
                                    @endcan
                                    @if ($row['account']->card_machine) <span class="d-block text-muted fs-12">Card machine: {{ $row['account']->card_machine }}</span> @endif
                                </td>
                                <td class="text-end text-nowrap">{{ money($row['sales']) }}</td>
                                <td class="text-end text-nowrap">{{ money($row['received']) }}</td>
                                <td class="text-end text-nowrap text-warning">{{ Decimal::isZero($row['refunds']) ? '' : money($row['refunds']) }}</td>
                                <td class="text-end text-nowrap fw-semibold pe-4">{{ money($row['net']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-6">No money taken or paid back in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <p class="fs-12 text-muted"><i class="ri-information-line me-1"></i>Cash is what stayed in the drawer after change. “Received on account” is customers and schools paying what they owe (RCT receipts); refunds include money paid back at the till and refunds of advances. Voided documents aren’t counted. Money from or to suppliers, expenses and transfers are in the Cash &amp; bank summary.</p>
</div>
