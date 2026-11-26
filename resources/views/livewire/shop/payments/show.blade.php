<div>
    @php
        $listLabel = $kind === 'supplier' ? 'Supplier payments' : 'Payments received';
        $party = $payment->party;
    @endphp

    <x-page-header :title="$payment->number" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), $listLabel => route('shop.payments.index', ['kind' => $kind]), $payment->number => null]">
        <x-slot:actions>
            @if ($canVoid)
                <button type="button" class="btn btn-sm btn-light text-danger" wire:click="confirmVoid"><i class="ri-close-circle-line me-1"></i>Void</button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4">
        <div class="col-xl-6 col-xxl-5">
            @if ($payment->isVoided())
                <div class="alert alert-danger">
                    <div class="fw-semibold">Void</div>
                    Voided {{ $payment->voided_at->format('j M Y, g:i a') }} by {{ $payment->voidedBy?->name ?? 'System' }}: {{ $payment->void_reason }}
                </div>
            @endif
            <div class="card">
                <div class="card-body">
                    <div class="hstack gap-2 mb-3">
                        <span @class(['badge', 'bg-success-subtle text-success' => ! $payment->isRefund(), 'bg-warning-subtle text-warning' => $payment->isRefund()])>{{ $payment->title() }}</span>
                    </div>
                    <div @class(['fs-2 fw-semibold mb-4', 'text-decoration-line-through text-muted' => $payment->isVoided()])>{{ money($payment->amount) }}</div>
                    <dl class="row mb-0 fs-13">
                        <dt class="col-5 text-muted fw-normal">{{ $kind === 'supplier' ? 'Supplier' : 'Customer' }}</dt>
                        <dd class="col-7">@if ($party)<a href="{{ $party->showUrl() }}" wire:navigate>{{ $party->name }}</a>@endif</dd>
                        <dt class="col-5 text-muted fw-normal">Date</dt><dd class="col-7">{{ $payment->payment_date->format('j M Y') }}</dd>
                        <dt class="col-5 text-muted fw-normal">{{ $payment->isIncoming() ? 'Received in' : 'Paid from' }}</dt>
                        <dd class="col-7">
                            @can('accounts.view')
                                <a href="{{ route('shop.accounts.show', $payment->account) }}" wire:navigate>{{ $payment->account->name }}</a>
                            @else
                                {{ $payment->account->name }}
                            @endcan
                            · {{ $payment->method->label() }}
                        </dd>
                        @if ($payment->reference_no) <dt class="col-5 text-muted fw-normal">Reference</dt><dd class="col-7">{{ $payment->reference_no }}</dd> @endif
                        @if (\App\Support\Decimal::isPositive($payment->discount))
                            <dt class="col-5 text-muted fw-normal">Discount</dt><dd class="col-7">{{ money($payment->discount) }} <span class="text-muted">(account reduced by {{ money($payment->settledAmount()) }} in all)</span></dd>
                        @endif
                        @if ($payment->document)
                            <dt class="col-5 text-muted fw-normal">For</dt>
                            <dd class="col-7">@if ($documentUrl)<a href="{{ $documentUrl }}" wire:navigate>{{ $payment->document->number }}</a>@else{{ $payment->document->number }}@endif</dd>
                        @endif
                        <dt class="col-5 text-muted fw-normal">Recorded by</dt><dd class="col-7">{{ $payment->user?->name ?? 'System' }}, {{ $payment->created_at->format('j M Y, g:i a') }}</dd>
                        @if ($payment->note) <dt class="col-12 text-muted fw-normal mt-2">Note</dt><dd class="col-12 mb-0">{{ $payment->note }}</dd> @endif
                    </dl>
                </div>
            </div>
            <p class="text-muted fs-12">Payments can’t be edited. If this one is wrong, void it and record it again.</p>
        </div>
    </div>

    @include('livewire.shop.partials.void-modal', [
        'number' => $payment->number,
        'effect' => $payment->account->name.' and '.($party?->name ?? 'the other party').'’s balance go back to how they were before it.',
        'payments' => [],
    ])
</div>
