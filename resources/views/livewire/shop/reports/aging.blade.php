@php
    $buckets = \App\Services\Reports\AgingReport::BUCKETS;
    $canOpen = $receivable ? auth('web')->user()->can('customers.view') : auth('web')->user()->can('suppliers.manage');
    $chart = collect($buckets)->map(fn ($label, $key) => (float) $totals[$key])->values();
@endphp
<div>
    <x-page-header :title="$title" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Reports' => route('shop.reports.index'), $title => null]">
        <x-slot:actions>@include('livewire.shop.reports.partials.actions')</x-slot:actions>
    </x-page-header>
    <p class="d-none d-print-block text-muted">{{ $currentShop->name }} · as of {{ $date->format('j M Y') }}</p>

    <div class="card d-print-none">
        <div class="card-body hstack flex-wrap gap-3 py-3">
            <label class="text-muted fs-13 mb-0" for="aging-date">As of</label>
            <div wire:ignore x-data="datePicker({ maxDate: new Date() })" style="width: 9.5rem">
                <input type="text" id="aging-date" class="form-control" placeholder="Today" autocomplete="off" wire:model.live="asOf">
            </div>
            <span class="text-muted fs-13">{{ $date->isToday() ? 'Today, '.$date->format('j M Y') : $date->format('j M Y') }}</span>
            <div class="ms-auto btn-group" role="group" aria-label="Receivable or payable">
                <a href="{{ route('shop.reports.aging', 'receivable') }}" wire:navigate @class(['btn btn-sm', 'btn-primary' => $receivable, 'btn-light' => ! $receivable])>Receivable</a>
                <a href="{{ route('shop.reports.aging', 'payable') }}" wire:navigate @class(['btn btn-sm', 'btn-primary' => ! $receivable, 'btn-light' => $receivable])>Payable</a>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-1">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="$receivable ? 'Customers and schools owe' : 'You owe suppliers'" :value="money($totals['balance'])" icon="ri-hand-coin-line" :color="$receivable ? 'warning' : 'danger'"
                         :hint="number_format($parties->total()).' '.($receivable ? Str::plural('account', $parties->total()) : Str::plural('supplier', $parties->total()))" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="0–30 days" :value="money($totals['current'])" icon="ri-time-line" color="success" hint="Charged in the last month" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="31–90 days" :value="money(Decimal::add($totals['days_31'], $totals['days_61']))" icon="ri-hourglass-line" color="warning" hint="One to three months old" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Over 90 days" :value="money($totals['days_90'])" icon="ri-alarm-warning-line" color="danger"
                         :hint="$receivable && $overLimit ? $overLimit.' over their credit limit' : 'Oldest and hardest to collect'" />
        </div>
    </div>

    <div class="card">
        <div class="card-header hstack flex-wrap gap-3 d-print-none">
            <div class="form-icon flex-grow-1" style="max-width: 18rem">
                <input type="search" class="form-control form-control-icon" placeholder="Name or phone" aria-label="Search" wire:model.live.debounce.300ms="search">
                <i class="ri-search-2-line text-muted"></i>
            </div>
            @if ($receivable)
                <select class="form-select w-auto" wire:model.live="type" aria-label="Customers or schools">
                    <option value="">Customers and schools</option>
                    <option value="school">Schools only</option>
                    <option value="customer">Customers only</option>
                </select>
            @endif
            <select class="form-select w-auto" wire:model.live="sort" aria-label="Sort">
                <option value="balance">Biggest balance first</option>
                <option value="days_90">Most overdue first</option>
                <option value="name">By name</option>
            </select>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="fs-13">
                            <th scope="col" class="ps-4">{{ $receivable ? 'Customer or school' : 'Supplier' }}</th>
                            <th scope="col" class="text-end">{{ $receivable ? 'Owes' : 'Owed' }}</th>
                            @foreach ($buckets as $label)
                                <th scope="col" class="text-end">{{ $label }}</th>
                            @endforeach
                            <th scope="col" class="pe-4">Oldest unpaid</th>
                        </tr>
                    </thead>
                    <tbody wire:loading.class="opacity-50">
                        @forelse ($parties as $row)
                            @php($party = $row['party'])
                            <tr wire:key="party-{{ $party->id }}" class="fs-13">
                                <td class="ps-4">
                                    @if ($canOpen)
                                        <a href="{{ $party->showUrl() }}" wire:navigate class="fw-semibold">{{ $party->name }}</a>
                                    @else
                                        <span class="fw-semibold">{{ $party->name }}</span>
                                    @endif
                                    @if ($receivable && $party->isSchool()) <span class="badge bg-info-subtle text-info ms-1">School</span> @endif
                                    <span class="d-block text-muted fs-12">
                                        {{ $party->phone }}
                                        @if ($receivable && $party->credit_limit !== null)
                                            {{ $party->phone ? '·' : '' }} limit {{ money($party->credit_limit) }}
                                            @if ((float) $row['balance'] > (float) $party->credit_limit) <span class="text-danger">over</span> @endif
                                        @endif
                                    </span>
                                </td>
                                <td class="text-end text-nowrap fw-semibold">{{ money($row['balance']) }}</td>
                                @foreach ($buckets as $key => $label)
                                    <td @class(['text-end text-nowrap', 'text-danger fw-semibold' => $key === 'days_90' && ! Decimal::isZero($row['buckets'][$key])])>{{ Decimal::isZero($row['buckets'][$key]) ? '' : money($row['buckets'][$key]) }}</td>
                                @endforeach
                                <td class="pe-4 text-nowrap text-muted">
                                    @if ($row['oldest'])
                                        {{ $row['oldest']->format('j M Y') }}
                                        <span class="d-block fs-12">{{ (int) $row['oldest']->diffInDays($date) }} days</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-6">{{ $search !== '' || $type !== '' ? 'No one matches these filters.' : ($receivable ? 'No customer or school owed anything on this date.' : 'Nothing was owed to suppliers on this date.') }}</td></tr>
                        @endforelse
                    </tbody>
                    @if ($parties->total() > 0)
                        <tfoot class="table-light fw-semibold">
                            <tr class="fs-13">
                                <td class="ps-4">Total ({{ number_format($parties->total()) }})</td>
                                <td class="text-end text-nowrap">{{ money($totals['balance']) }}</td>
                                @foreach ($buckets as $key => $label)
                                    <td class="text-end text-nowrap">{{ money($totals[$key]) }}</td>
                                @endforeach
                                <td class="pe-4"></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
        @if ($parties->hasPages())
            <div class="card-footer d-print-none">{{ $parties->links() }}</div>
        @endif
    </div>

    @if ($parties->total() > 0)
        <div class="card d-print-none">
            <div class="card-header"><h5 class="card-title mb-0">By age</h5></div>
            <div class="card-body">
                <div wire:ignore wire:key="aging-chart-{{ md5(json_encode($chart)) }}" x-data="apexChart({
                    chart: { type: 'bar', height: 240 },
                    series: [{ name: @js($receivable ? 'Owed to you' : 'You owe'), data: @js($chart) }],
                    xaxis: { categories: @js(array_values($buckets)) },
                    yaxis: { labels: { formatter: (value) => 'Rs. ' + Math.round(value).toLocaleString('en-PK') } },
                    tooltip: { y: { formatter: (value) => 'Rs. ' + value.toLocaleString('en-PK', { maximumFractionDigits: 2 }) } },
                    colors: ['--bs-success', '--bs-info', '--bs-warning', '--bs-danger'],
                    plotOptions: { bar: { borderRadius: 4, columnWidth: '45%', distributed: true } },
                    legend: { show: false },
                })"></div>
            </div>
        </div>
    @endif

    <p class="fs-12 text-muted"><i class="ri-information-line me-1"></i>Worked out from each {{ $receivable ? 'customer’s and school’s' : 'supplier’s' }} ledger: payments, returns and other credits settle the oldest charges first, and what’s still unpaid is aged from the day it was charged. Voided documents are left out. Anyone paid in advance isn’t listed.</p>
</div>
