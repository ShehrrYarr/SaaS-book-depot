<div>
    @php
        $listLabel = $customer->isSchool() ? 'Schools' : 'Customers';
        $listUrl = $customer->isSchool() ? route('shop.schools.index') : route('shop.customers.index');
        $available = $customer->availableCredit();
    @endphp

    <x-page-header :title="$customer->name" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), $listLabel => $listUrl, $customer->name => null]">
        <x-slot:actions>
            @if ($canManage)
                <button type="button" class="btn btn-sm btn-light" wire:click="openCustomerForm({{ $customer->id }})"><i class="ri-pencil-line me-1"></i>Edit</button>
            @endif
            @if ($canRefund && \App\Support\Decimal::isNegative($customer->balance))
                <a href="{{ route('shop.payments.create', ['kind' => 'customer', 'customer' => $customer->id, 'refund' => 1]) }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-arrow-go-back-line me-1"></i>Refund advance</a>
            @endif
            @if ($canReceive && $customer->is_active)
                <a href="{{ route('shop.payments.create', ['kind' => 'customer', 'customer' => $customer->id]) }}" wire:navigate class="btn btn-sm btn-primary"><i class="ri-hand-coin-line me-1"></i>Receive payment</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4">
        <div class="col-xxl-3 col-xl-4">
            <div class="card">
                <div class="card-body">
                    <div class="hstack gap-2 mb-3">
                        <span class="badge {{ $customer->isSchool() ? 'bg-info-subtle text-info' : 'bg-primary-subtle text-primary' }}">{{ $customer->isSchool() ? 'School' : 'Customer' }}</span>
                        @if (! $customer->is_active) <span class="badge bg-secondary-subtle text-secondary">Inactive</span> @endif
                    </div>
                    <div class="mb-4">
                        <div class="text-muted fs-13 mb-1">Balance</div>
                        <x-party-balance :amount="$customer->balance" large />
                    </div>
                    <dl class="row mb-0 fs-13">
                        <dt class="col-5 text-muted fw-normal">Prices</dt><dd class="col-7">{{ $customer->price_level->label() }}</dd>
                        <dt class="col-5 text-muted fw-normal">Credit limit</dt>
                        <dd class="col-7">
                            {{ $customer->credit_limit === null ? 'No limit' : money($customer->credit_limit) }}
                            @if ($available !== null)
                                <div @class(['fs-12', 'text-danger' => \App\Support\Decimal::isNegative($available), 'text-muted' => ! \App\Support\Decimal::isNegative($available)])>
                                    {{ \App\Support\Decimal::isNegative($available) ? 'Over by '.money(ltrim($available, '-')) : money($available).' available' }}
                                </div>
                            @endif
                        </dd>
                        @if ($customer->contact_person) <dt class="col-5 text-muted fw-normal">Contact</dt><dd class="col-7">{{ $customer->contact_person }}</dd> @endif
                        @if ($customer->phone) <dt class="col-5 text-muted fw-normal">Phone</dt><dd class="col-7"><a href="tel:{{ preg_replace('/[^\d+]/', '', $customer->phone) }}">{{ $customer->phone }}</a></dd> @endif
                        @if ($customer->email) <dt class="col-5 text-muted fw-normal">Email</dt><dd class="col-7 text-break">{{ $customer->email }}</dd> @endif
                        @if ($customer->city || $customer->address)
                            <dt class="col-5 text-muted fw-normal">Address</dt><dd class="col-7">{{ collect([$customer->address, $customer->city])->filter()->implode(', ') }}</dd>
                        @endif
                        @if ($customer->isSchool())
                            <dt class="col-5 text-muted fw-normal">Class sets</dt>
                            <dd class="col-7"><a href="{{ route('shop.class-sets.index', ['school' => $customer->id]) }}" wire:navigate>{{ $classSetsCount }}</a></dd>
                        @endif
                        @if ($customer->notes)
                            <dt class="col-12 text-muted fw-normal mt-2">Notes</dt><dd class="col-12 mb-0">{{ $customer->notes }}</dd>
                        @endif
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-xxl-9 col-xl-8">
            @include('livewire.shop.partials.party-ledger', ['ledger' => $ledger, 'supplier' => false, 'statementUrl' => route('shop.customers.statement', ['customer' => $customer, 'from' => $from ?: null, 'to' => $to ?: null])])
        </div>
    </div>

    @include('livewire.shop.customers.partials.form-modal')
</div>
