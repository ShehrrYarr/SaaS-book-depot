<div>
    <x-page-header :title="$supplier->name" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Suppliers' => route('shop.suppliers.index'), $supplier->name => null]">
        <x-slot:actions>
            <button type="button" class="btn btn-sm btn-light" wire:click="openSupplierForm({{ $supplier->id }})"><i class="ri-pencil-line me-1"></i>Edit</button>
            <a href="{{ route('shop.purchase-returns.create', ['supplier' => $supplier->id]) }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-arrow-go-back-line me-1"></i>Return items</a>
            <a href="{{ route('shop.purchases.create', ['supplier' => $supplier->id]) }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-file-list-3-line me-1"></i>New bill</a>
            @if ($supplier->is_active)
                <a href="{{ route('shop.payments.create', ['kind' => 'supplier', 'supplier' => $supplier->id]) }}" wire:navigate class="btn btn-sm btn-primary"><i class="ri-send-plane-line me-1"></i>Pay supplier</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4">
        <div class="col-xxl-3 col-xl-4">
            <div class="card">
                <div class="card-body">
                    @if (! $supplier->is_active) <span class="badge bg-secondary-subtle text-secondary mb-3">Inactive</span> @endif
                    <div class="mb-4">
                        <div class="text-muted fs-13 mb-1">Balance</div>
                        <x-party-balance :amount="$supplier->balance" supplier large />
                    </div>
                    <dl class="row mb-0 fs-13">
                        <dt class="col-5 text-muted fw-normal">Bills</dt><dd class="col-7">{{ $billsCount }}</dd>
                        <dt class="col-5 text-muted fw-normal">Bought this year</dt><dd class="col-7">{{ money($boughtThisYear) }}</dd>
                        @if ($supplier->contact_person) <dt class="col-5 text-muted fw-normal">Contact</dt><dd class="col-7">{{ $supplier->contact_person }}</dd> @endif
                        @if ($supplier->phone) <dt class="col-5 text-muted fw-normal">Phone</dt><dd class="col-7"><a href="tel:{{ preg_replace('/[^\d+]/', '', $supplier->phone) }}">{{ $supplier->phone }}</a></dd> @endif
                        @if ($supplier->email) <dt class="col-5 text-muted fw-normal">Email</dt><dd class="col-7 text-break">{{ $supplier->email }}</dd> @endif
                        @if ($supplier->city || $supplier->address)
                            <dt class="col-5 text-muted fw-normal">Address</dt><dd class="col-7">{{ collect([$supplier->address, $supplier->city])->filter()->implode(', ') }}</dd>
                        @endif
                        @if ($supplier->ntn) <dt class="col-5 text-muted fw-normal">NTN</dt><dd class="col-7">{{ $supplier->ntn }}</dd> @endif
                        @if ($supplier->notes)
                            <dt class="col-12 text-muted fw-normal mt-2">Notes</dt><dd class="col-12 mb-0">{{ $supplier->notes }}</dd>
                        @endif
                    </dl>
                </div>
            </div>

            <div class="card">
                <div class="card-header hstack">
                    <h6 class="card-title mb-0 flex-grow-1">Recent bills</h6>
                    <a href="{{ route('shop.purchases.index', ['supplier' => $supplier->id]) }}" wire:navigate class="fs-13">All bills</a>
                </div>
                <ul class="list-group list-group-flush">
                    @forelse ($recentBills as $bill)
                        <li class="list-group-item hstack gap-2 fs-13" wire:key="bill-{{ $bill->id }}">
                            <div class="flex-grow-1">
                                <a href="{{ route('shop.purchases.show', $bill) }}" wire:navigate class="fw-semibold">{{ $bill->number }}</a>
                                @if ($bill->isVoided()) <span class="badge bg-danger-subtle text-danger ms-1">Void</span> @endif
                                <div class="text-muted fs-12">{{ $bill->bill_date->format('j M Y') }}{{ $bill->supplier_invoice_no ? ' · their bill '.$bill->supplier_invoice_no : '' }}</div>
                            </div>
                            <span @class(['text-nowrap', 'text-decoration-line-through text-muted' => $bill->isVoided()])>{{ money($bill->total) }}</span>
                        </li>
                    @empty
                        <li class="list-group-item text-muted fs-13">No bills yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="col-xxl-9 col-xl-8">
            @include('livewire.shop.partials.party-ledger', ['ledger' => $ledger, 'supplier' => true, 'statementUrl' => route('shop.suppliers.statement', ['supplier' => $supplier, 'from' => $from ?: null, 'to' => $to ?: null])])
        </div>
    </div>

    @include('livewire.shop.suppliers.partials.form-modal')
</div>
