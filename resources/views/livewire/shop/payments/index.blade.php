<div>
    <x-page-header :title="$pageTitle" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), $pageTitle => null]">
        <x-slot:actions>
            @if ($canCreate)
                <a href="{{ route('shop.payments.create', ['kind' => $kind]) }}" wire:navigate class="btn btn-sm btn-primary">
                    <i class="{{ $isSupplier ? 'ri-send-plane-line' : 'ri-hand-coin-line' }} me-1"></i>{{ $isSupplier ? 'Pay a supplier' : 'Receive payment' }}
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4 mb-1">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="($isSupplier ? 'Paid' : 'Received').($filtered ? ' (filtered)' : ', all time')" :value="money($paidTotal)" :icon="$isSupplier ? 'ri-send-plane-line' : 'ri-hand-coin-line'" color="success" />
        </div>
        @if (\App\Support\Decimal::isPositive($refundTotal))
            <div class="col-sm-6 col-xl-3">
                <x-stat-card :label="$isSupplier ? 'Refunds received' : 'Refunds paid'" :value="money($refundTotal)" icon="ri-arrow-go-back-line" color="warning" />
            </div>
        @endif
    </div>

    <div class="card">
        <div class="card-header hstack flex-wrap gap-3">
            <div class="form-icon flex-grow-1" style="max-width: 22rem">
                <input type="search" class="form-control form-control-icon" placeholder="Search number, name or reference" aria-label="Search payments" wire:model.live.debounce.300ms="search">
                <i class="ri-search-2-line text-muted"></i>
            </div>
            <div wire:ignore x-data="datePicker()" style="width: 9.5rem">
                <input type="text" class="form-control" placeholder="From dd/mm/yyyy" aria-label="From date" autocomplete="off" data-date-filter wire:model.live="from">
            </div>
            <div wire:ignore x-data="datePicker()" style="width: 9.5rem">
                <input type="text" class="form-control" placeholder="To dd/mm/yyyy" aria-label="To date" autocomplete="off" data-date-filter wire:model.live="to">
            </div>
            @if ($filtered)
                <button type="button" class="btn btn-link btn-sm text-decoration-none" wire:click="clearFilters"
                        x-on:click="$el.closest('.card-header').querySelectorAll('[data-date-filter]').forEach(input => input.value = '')">Clear filters</button>
            @endif
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="fs-13">
                            <th scope="col" class="ps-4">Number</th>
                            <th scope="col">Date</th>
                            <th scope="col">{{ $isSupplier ? 'Supplier' : 'From' }}</th>
                            <th scope="col">{{ $isSupplier ? 'Paid from' : 'Received in' }}</th>
                            <th scope="col" class="text-end">Amount</th>
                            <th scope="col" class="pe-4">By</th>
                        </tr>
                    </thead>
                    <tbody wire:loading.class="opacity-50">
                        @forelse ($payments as $payment)
                            <tr wire:key="payment-{{ $payment->id }}" @class(['fs-13', 'text-muted' => $payment->isVoided()])>
                                <td class="ps-4">
                                    <a href="{{ route('shop.payments.show', $payment) }}" wire:navigate class="fw-semibold font-monospace">{{ $payment->number }}</a>
                                    @if ($payment->isVoided()) <span class="badge bg-danger-subtle text-danger ms-1">Void</span>
                                    @elseif ($payment->isRefund()) <span class="badge bg-warning-subtle text-warning ms-1">Refund</span> @endif
                                </td>
                                <td class="text-nowrap">{{ $payment->payment_date->format('j M Y') }}</td>
                                <td>
                                    @if ($payment->party)
                                        <a href="{{ $payment->party->showUrl() }}" wire:navigate class="text-body">{{ $payment->party->name }}</a>
                                    @endif
                                </td>
                                <td>
                                    {{ $payment->account->name }}
                                    @if ($payment->method->value !== 'cash') <span class="text-muted">· {{ $payment->method->label() }}</span> @endif
                                    @if ($payment->reference_no) <div class="text-muted fs-12">{{ $payment->reference_no }}</div> @endif
                                </td>
                                <td @class(['text-end text-nowrap fw-semibold', 'text-decoration-line-through' => $payment->isVoided()])>
                                    {{ money($payment->amount) }}
                                    @if (\App\Support\Decimal::isPositive($payment->discount)) <div class="fs-11 text-muted fw-normal">+ {{ money($payment->discount) }} discount</div> @endif
                                </td>
                                <td class="pe-4 text-muted">{{ $payment->user?->name ?? 'System' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-6">{{ $filtered ? 'No payments match these filters.' : ($isSupplier ? 'No supplier payments yet.' : 'No payments received yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($payments->hasPages())
            <div class="card-footer">{{ $payments->links() }}</div>
        @endif
    </div>
</div>
