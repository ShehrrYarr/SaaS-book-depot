<div>
    <x-page-header :title="$shift->title().' · '.$shift->user->name" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Shifts' => route('shop.shifts.index'), $shift->title() => null]">
        <x-slot:actions>
            <a href="{{ route('shop.sales.index', ['shift' => $shift->id]) }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-file-list-3-line me-1"></i>Its sales</a>
            @if ($shift->isOpen() && $shift->user_id === auth()->id())
                <a href="{{ route('shop.pos') }}" wire:navigate class="btn btn-sm btn-primary"><i class="ri-shopping-cart-2-line me-1"></i>Back to the till</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4">
        <div class="col-xl-7">
            <div class="row g-4 mb-1">
                <div class="col-sm-6"><x-stat-card label="Sales" :value="$summary['sales_count'].' · '.money($summary['sales_total'])" icon="ri-shopping-bag-3-line" color="primary"
                                                   :hint="$summary['voided_count'] ? $summary['voided_count'].' voided, not counted' : null" /></div>
                <div class="col-sm-6"><x-stat-card label="Returns" :value="$summary['returns_count'].' · '.money($summary['returns_total'])" icon="ri-arrow-go-back-line" color="warning" /></div>
            </div>

            <div class="card">
                <div class="card-header"><h6 class="card-title mb-0">Cash in the drawer</h6></div>
                <div class="card-body">
                    <dl class="row mb-0 fs-13 gy-2">
                        <dt class="col-7 text-muted fw-normal">Opening float</dt>
                        <dd class="col-5 text-end mb-0">{{ money($shift->opening_float) }}</dd>
                        @foreach ($summary['cash'] as $row)
                            <dt class="col-7 text-muted fw-normal">{{ $row['label'] }}</dt>
                            <dd @class(['col-5 text-end mb-0', 'text-danger' => \App\Support\Decimal::isNegative($row['amount'])])>{{ money($row['amount']) }}</dd>
                        @endforeach
                        <dt class="col-7 fw-semibold border-top pt-2">Expected in the drawer</dt>
                        <dd class="col-5 text-end fw-semibold fs-5 border-top pt-2 mb-0">{{ money($shift->isOpen() ? $summary['expected'] : $shift->expected_cash) }}</dd>
                    </dl>
                    <p class="text-muted fs-12 mb-0 mt-3">Counts every Cash in Hand movement {{ $shift->user->name }} made during the shift: cash sales after change, payments received, refunds, and any cash expenses or deposits.</p>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h6 class="card-title mb-0">Not in the drawer</h6></div>
                <div class="card-body">
                    <dl class="row mb-0 fs-13 gy-2">
                        @foreach ($summary['by_method'] as $row)
                            @continue($row['label'] === 'Cash')
                            <dt class="col-7 text-muted fw-normal">{{ $row['label'] }}</dt>
                            <dd class="col-5 text-end mb-0">{{ money($row['amount']) }}</dd>
                        @endforeach
                        <dt class="col-7 text-muted fw-normal">On customers’ accounts</dt>
                        <dd class="col-5 text-end mb-0">{{ money($summary['on_account']) }}</dd>
                        @if (\App\Support\Decimal::isPositive($summary['exchanged']))
                            <dt class="col-7 text-muted fw-normal">Covered by goods exchanged</dt>
                            <dd class="col-5 text-end mb-0">{{ money($summary['exchanged']) }}</dd>
                        @endif
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card">
                <div class="card-body">
                    <dl class="row mb-0 fs-13">
                        <dt class="col-5 text-muted fw-normal">Cashier</dt><dd class="col-7">{{ $shift->user->name }}</dd>
                        <dt class="col-5 text-muted fw-normal">Opened</dt><dd class="col-7">{{ $shift->opened_at->format('j M Y, g:i a') }}</dd>
                        @if ($shift->closed_at)
                            <dt class="col-5 text-muted fw-normal">Closed</dt><dd class="col-7">{{ $shift->closed_at->format('j M Y, g:i a') }}@if ($shift->closedBy && $shift->closed_by !== $shift->user_id) by {{ $shift->closedBy->name }}@endif</dd>
                        @endif
                    </dl>
                </div>
            </div>

            @if ($shift->isOpen())
                <div class="card border-primary">
                    <div class="card-header"><h6 class="card-title mb-0">Close the shift</h6></div>
                    <div class="card-body">
                        <form wire:submit="close" novalidate class="vstack gap-3">
                            <x-form.input name="counted" label="Cash counted in the drawer" prefix="Rs." inputmode="decimal" required live />
                            @if ($difference !== null)
                                <div @class(['fs-13 fw-semibold', 'text-success' => \App\Support\Decimal::isZero($difference), 'text-warning' => \App\Support\Decimal::isPositive($difference), 'text-danger' => \App\Support\Decimal::isNegative($difference)])>
                                    @if (\App\Support\Decimal::isZero($difference))
                                        Matches what’s expected.
                                    @elseif (\App\Support\Decimal::isPositive($difference))
                                        {{ money($difference) }} over.
                                    @else
                                        {{ money(\App\Support\Decimal::abs($difference)) }} short.
                                    @endif
                                </div>
                            @endif
                            <div>
                                <label class="form-label" for="f-note">Note</label>
                                <textarea id="f-note" rows="2" wire:model="note" maxlength="500" class="form-control" placeholder="e.g. Rs. 500 taken for tea, receipt in drawer"></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="close"
                                    wire:confirm="Close {{ $shift->title() }}? The cashier will need to open a new shift to keep selling.">
                                <span wire:loading wire:target="close" class="spinner-border spinner-border-sm me-1" role="status"></span>Close shift
                            </button>
                            <p class="text-muted fs-12 mb-0">The count is recorded with the shift; any difference doesn’t change the Cash in Hand balance. Record a real shortage as an expense if needed.</p>
                        </form>
                    </div>
                </div>
            @else
                <div class="card">
                    <div class="card-header"><h6 class="card-title mb-0">Cash count</h6></div>
                    <div class="card-body">
                        <dl class="row mb-0 fs-13 gy-2">
                            <dt class="col-7 text-muted fw-normal">Expected</dt><dd class="col-5 text-end mb-0">{{ money($shift->expected_cash) }}</dd>
                            <dt class="col-7 text-muted fw-normal">Counted</dt><dd class="col-5 text-end mb-0">{{ money($shift->counted_cash) }}</dd>
                            <dt class="col-7 fw-semibold border-top pt-2">Difference</dt>
                            <dd @class(['col-5 text-end fw-semibold border-top pt-2 mb-0', 'text-success' => \App\Support\Decimal::isZero($shift->difference), 'text-warning' => \App\Support\Decimal::isPositive($shift->difference), 'text-danger' => \App\Support\Decimal::isNegative($shift->difference)])>
                                {{ \App\Support\Decimal::isZero($shift->difference) ? 'Matched' : (\App\Support\Decimal::isPositive($shift->difference) ? money($shift->difference).' over' : money(\App\Support\Decimal::abs($shift->difference)).' short') }}
                            </dd>
                            @if ($shift->closing_note)
                                <dt class="col-12 text-muted fw-normal mt-2">Note</dt><dd class="col-12 mb-0">{{ $shift->closing_note }}</dd>
                            @endif
                        </dl>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
