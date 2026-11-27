<div>
    <x-page-header title="Shifts" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Shifts' => null]">
        <x-slot:actions>
            @if ($myOpen)
                <a href="{{ route('shop.shifts.show', $myOpen) }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-safe-2-line me-1"></i>Close my shift</a>
            @endif
            @can('pos.access')
                <a href="{{ route('shop.pos') }}" wire:navigate class="btn btn-sm btn-primary"><i class="ri-shopping-cart-2-line me-1"></i>Point of sale</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="card-header hstack flex-wrap gap-3">
            <select class="form-select w-auto" wire:model.live="status" aria-label="Filter by status">
                <option value="">Open and closed</option>
                <option value="open">Open</option>
                <option value="closed">Closed</option>
            </select>
            @if ($manage)
                <select class="form-select w-auto" wire:model.live="cashier" aria-label="Filter by cashier">
                    <option value="">Every cashier</option>
                    @foreach ($cashiers as $option)
                        <option value="{{ $option->id }}">{{ $option->name }}</option>
                    @endforeach
                </select>
            @endif
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="fs-13">
                            <th scope="col" class="ps-4">Shift</th>
                            <th scope="col">Cashier</th>
                            <th scope="col">Opened</th>
                            <th scope="col">Closed</th>
                            <th scope="col" class="text-end">Sales</th>
                            <th scope="col" class="text-end">Expected cash</th>
                            <th scope="col" class="text-end">Counted</th>
                            <th scope="col" class="text-end pe-4">Over / short</th>
                        </tr>
                    </thead>
                    <tbody wire:loading.class="opacity-50">
                        @forelse ($shifts as $shift)
                            <tr wire:key="shift-{{ $shift->id }}" class="fs-13">
                                <td class="ps-4">
                                    <a href="{{ route('shop.shifts.show', $shift) }}" wire:navigate class="fw-semibold">{{ $shift->title() }}</a>
                                    @if ($shift->isOpen()) <span class="badge bg-success-subtle text-success ms-1">Open</span> @endif
                                </td>
                                <td>{{ $shift->user->name }}</td>
                                <td class="text-nowrap">{{ $shift->opened_at->format('j M, g:i a') }}</td>
                                <td class="text-nowrap">{{ $shift->closed_at?->format('j M, g:i a') ?? '—' }}</td>
                                <td class="text-end text-nowrap">{{ $shift->sales_count }} · {{ money($shift->sales_total ?? 0) }}</td>
                                <td class="text-end text-nowrap">{{ money($shift->expected_cash) }}</td>
                                <td class="text-end text-nowrap">{{ money($shift->counted_cash) }}</td>
                                <td class="text-end text-nowrap pe-4">
                                    @if ($shift->difference === null)
                                        —
                                    @elseif (\App\Support\Decimal::isZero($shift->difference))
                                        <span class="text-success">Matched</span>
                                    @elseif (\App\Support\Decimal::isPositive($shift->difference))
                                        <span class="text-warning">{{ money($shift->difference) }} over</span>
                                    @else
                                        <span class="text-danger">{{ money(\App\Support\Decimal::abs($shift->difference)) }} short</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-6">No shifts yet. A shift starts when a cashier opens the point of sale.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($shifts->hasPages())
            <div class="card-footer">{{ $shifts->links() }}</div>
        @endif
    </div>
</div>
