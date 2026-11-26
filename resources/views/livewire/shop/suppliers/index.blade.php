<div>
    <x-page-header title="Suppliers" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Suppliers' => null]">
        <x-slot:actions>
            <a href="{{ route('shop.purchases.create') }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-file-list-3-line me-1"></i>New purchase bill</a>
            <button type="button" class="btn btn-sm btn-primary" wire:click="openSupplierForm"><i class="ri-add-line me-1"></i>Add supplier</button>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4 mb-1">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="You owe suppliers" :value="money($payable)" icon="ri-truck-line" color="danger"
                         :hint="$owedCount.' '.Str::plural('supplier', $owedCount).' to pay'" />
        </div>
    </div>

    <div class="card">
        <div class="card-header hstack flex-wrap gap-3">
            <div class="form-icon flex-grow-1" style="max-width: 22rem">
                <input type="search" class="form-control form-control-icon" placeholder="Search name, contact, phone or city" aria-label="Search suppliers" wire:model.live.debounce.300ms="search">
                <i class="ri-search-2-line text-muted"></i>
            </div>
            <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" role="switch" id="f-owed" wire:model.live="owed">
                <label class="form-check-label" for="f-owed">You owe them</label>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <x-table.sort-header column="name" :active="$this->activeSort()" :direction="$direction">Supplier</x-table.sort-header>
                            <th scope="col">Contact</th>
                            <x-table.sort-header column="city" :active="$this->activeSort()" :direction="$direction">City</x-table.sort-header>
                            <x-table.sort-header column="bills" :active="$this->activeSort()" :direction="$direction" align="end">Bills</x-table.sort-header>
                            <x-table.sort-header column="balance" :active="$this->activeSort()" :direction="$direction" align="end">Balance</x-table.sort-header>
                            <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody wire:loading.class="opacity-50">
                        @forelse ($suppliers as $supplier)
                            <tr wire:key="supplier-{{ $supplier->id }}" @class(['opacity-75' => ! $supplier->is_active])>
                                <td>
                                    <a href="{{ route('shop.suppliers.show', $supplier) }}" wire:navigate class="fw-semibold text-body">{{ $supplier->name }}</a>
                                    @if (! $supplier->is_active) <span class="badge bg-secondary-subtle text-secondary ms-1">Inactive</span> @endif
                                </td>
                                <td class="fs-13">
                                    {{ $supplier->contact_person ?? '' }}
                                    @if ($supplier->phone) <div class="text-muted">{{ $supplier->phone }}</div> @endif
                                    @if (! $supplier->contact_person && ! $supplier->phone) — @endif
                                </td>
                                <td class="fs-13">{{ $supplier->city ?? '—' }}</td>
                                <td class="text-end">{{ $supplier->bills_count }}</td>
                                <td class="text-end text-nowrap"><x-party-balance :amount="$supplier->balance" supplier /></td>
                                <td class="text-end text-nowrap">
                                    @if ($supplier->is_active)
                                        <a href="{{ route('shop.payments.create', ['kind' => 'supplier', 'supplier' => $supplier->id]) }}" wire:navigate class="btn btn-sm btn-light" x-tooltip="'Pay supplier'" aria-label="Pay supplier"><i class="ri-send-plane-line"></i></a>
                                    @endif
                                    <button type="button" class="btn btn-sm btn-light" wire:click="openSupplierForm({{ $supplier->id }})" x-tooltip="'Edit'" aria-label="Edit"><i class="ri-pencil-line"></i></button>
                                    <button type="button" class="btn btn-sm btn-light text-danger" x-tooltip="'Delete'" aria-label="Delete"
                                            x-on:click="BookDepot.confirm({ title: @js("Delete {$supplier->name}?"), text: 'Only suppliers with no bills or account history can be deleted.', confirmText: 'Delete' }).then(ok => ok && $wire.delete({{ $supplier->id }}))">
                                        <i class="ri-delete-bin-line"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-6">{{ $search !== '' || $owed ? 'No suppliers match these filters.' : 'No suppliers yet. Add the publishers and wholesalers you buy from.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($suppliers->hasPages())
            <div class="card-footer">{{ $suppliers->links() }}</div>
        @endif
    </div>

    @include('livewire.shop.suppliers.partials.form-modal')
</div>
