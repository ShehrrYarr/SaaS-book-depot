@php($dates = ['from' => $range->from->format('d/m/Y'), 'to' => $range->to->format('d/m/Y')])
<div>
    <x-page-header title="Cash & bank summary" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Reports' => route('shop.reports.index'), 'Cash & bank summary' => null]">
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
            <x-stat-card label="At the start" :value="money($summary['totals']['opening'])" icon="ri-wallet-3-line" color="secondary" :hint="'Before '.$range->from->format('j M Y')" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Money in" :value="money($summary['totals']['in'])" icon="ri-arrow-down-circle-line" color="success" hint="Every account, transfers included" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Money out" :value="money($summary['totals']['out'])" icon="ri-arrow-up-circle-line" color="danger" hint="Every account, transfers included" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="At the end" :value="money($summary['totals']['closing'])" icon="ri-bank-line" color="primary" :hint="'On '.$range->to->format('j M Y')" />
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-7">
            <div class="card card-h-100">
                <div class="card-header"><h5 class="card-title mb-0">By account</h5></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 fs-13">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col" class="ps-4">Account</th>
                                    <th scope="col" class="text-end">Opening</th>
                                    <th scope="col" class="text-end">In</th>
                                    <th scope="col" class="text-end">Out</th>
                                    <th scope="col" class="text-end pe-4">Closing</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($summary['accounts'] as $row)
                                    <tr wire:key="account-{{ $row['account']->id }}">
                                        <td class="ps-4">
                                            <a href="{{ route('shop.accounts.show', ['account' => $row['account']] + $dates) }}" wire:navigate class="fw-semibold">{{ $row['account']->name }}</a>
                                            @unless ($row['account']->is_active) <span class="badge bg-secondary-subtle text-secondary ms-1">Inactive</span> @endunless
                                        </td>
                                        <td class="text-end text-nowrap text-muted">{{ money($row['opening']) }}</td>
                                        <td class="text-end text-nowrap text-success">{{ Decimal::isZero($row['in']) ? '' : money($row['in']) }}</td>
                                        <td class="text-end text-nowrap text-danger">{{ Decimal::isZero($row['out']) ? '' : money($row['out']) }}</td>
                                        <td @class(['text-end text-nowrap fw-semibold pe-4', 'text-danger' => Decimal::isNegative($row['closing'])])>{{ money($row['closing']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-light fw-semibold">
                                <tr>
                                    <td class="ps-4">Total</td>
                                    <td class="text-end text-nowrap">{{ money($summary['totals']['opening']) }}</td>
                                    <td class="text-end text-nowrap">{{ money($summary['totals']['in']) }}</td>
                                    <td class="text-end text-nowrap">{{ money($summary['totals']['out']) }}</td>
                                    <td class="text-end text-nowrap pe-4">{{ money($summary['totals']['closing']) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card card-h-100">
                <div class="card-header"><h5 class="card-title mb-0">By kind</h5></div>
                <div class="card-body p-0">
                    <table class="table align-middle mb-0 fs-13">
                        <thead class="table-light">
                            <tr>
                                <th scope="col" class="ps-4">Kind</th>
                                <th scope="col" class="text-end">In</th>
                                <th scope="col" class="text-end pe-4">Out</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($summary['types'] as $row)
                                <tr wire:key="type-{{ $row['type']->value }}">
                                    <td class="ps-4"><span class="badge {{ $row['type']->badgeClass() }}">{{ $row['type']->label() }}</span></td>
                                    <td class="text-end text-nowrap">{{ Decimal::isZero($row['in']) ? '' : money($row['in']) }}</td>
                                    <td class="text-end text-nowrap pe-4">{{ Decimal::isZero($row['out']) ? '' : money($row['out']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-6">No money moved in this period.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <p class="fs-12 text-muted"><i class="ri-information-line me-1"></i>Straight from each account’s ledger, so it matches the Cash &amp; bank pages. A voided document shows on the day it was recorded and again, reversed, on the day it was voided. Click an account to see each movement.</p>
</div>
