<div>
    <x-page-header :title="$pageTitle" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), $pageTitle => null]">
        <x-slot:actions>
            @if ($canReceive)
                <a href="{{ route('shop.payments.create', ['kind' => 'customer']) }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-hand-coin-line me-1"></i>Receive payment</a>
            @endif
            @if ($canManage)
                <button type="button" class="btn btn-sm btn-primary" wire:click="openCustomerForm(null, '{{ $type === 'school' ? 'school' : 'individual' }}')">
                    <i class="ri-add-line me-1"></i>{{ $type === 'school' ? 'Add school' : 'Add customer' }}
                </button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4 mb-1">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="They owe you" :value="money($receivable)" icon="ri-hand-coin-line" color="warning"
                         :hint="$owingCount.' '.Str::plural($type === 'school' ? 'school' : 'account', $owingCount).' with a balance'" />
        </div>
    </div>

    <div class="card">
        <div class="card-header hstack flex-wrap gap-3">
            <div class="form-icon flex-grow-1" style="max-width: 22rem">
                <input type="search" class="form-control form-control-icon" placeholder="Search name, contact, phone or city" aria-label="Search" wire:model.live.debounce.300ms="search">
                <i class="ri-search-2-line text-muted"></i>
            </div>
            <div class="btn-group" role="group" aria-label="Customers or schools">
                @foreach (['' => 'Everyone', 'individual' => 'Customers', 'school' => 'Schools'] as $value => $label)
                    <input type="radio" class="btn-check" id="type-filter-{{ $value ?: 'all' }}" value="{{ $value }}" wire:model.live="type">
                    <label class="btn btn-sm btn-outline-primary" for="type-filter-{{ $value ?: 'all' }}">{{ $label }}</label>
                @endforeach
            </div>
            <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" role="switch" id="f-owing" wire:model.live="owing">
                <label class="form-check-label" for="f-owing">Owe something</label>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <x-table.sort-header column="name" :active="$this->activeSort()" :direction="$direction">Name</x-table.sort-header>
                            <th scope="col">Contact</th>
                            <x-table.sort-header column="city" :active="$this->activeSort()" :direction="$direction">City</x-table.sort-header>
                            <th scope="col">Prices</th>
                            <x-table.sort-header column="balance" :active="$this->activeSort()" :direction="$direction" align="end">Balance</x-table.sort-header>
                            <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody wire:loading.class="opacity-50">
                        @forelse ($customers as $customer)
                            <tr wire:key="customer-{{ $customer->id }}" @class(['opacity-75' => ! $customer->is_active])>
                                <td>
                                    <a href="{{ route('shop.customers.show', $customer) }}" wire:navigate class="fw-semibold text-body">{{ $customer->name }}</a>
                                    @if ($type === '' && $customer->isSchool()) <span class="badge bg-info-subtle text-info ms-1">School</span> @endif
                                    @if (! $customer->is_active) <span class="badge bg-secondary-subtle text-secondary ms-1">Inactive</span> @endif
                                    @if ($customer->isSchool() && $customer->class_sets_count)
                                        <div class="fs-12"><a href="{{ route('shop.class-sets.index', ['school' => $customer->id]) }}" wire:navigate class="text-muted">{{ $customer->class_sets_count }} class {{ Str::plural('set', $customer->class_sets_count) }}</a></div>
                                    @endif
                                </td>
                                <td class="fs-13">
                                    {{ $customer->contact_person ?? '' }}
                                    @if ($customer->phone) <div class="text-muted">{{ $customer->phone }}</div> @endif
                                    @if (! $customer->contact_person && ! $customer->phone) — @endif
                                </td>
                                <td class="fs-13">{{ $customer->city ?? '—' }}</td>
                                <td class="fs-13">{{ $customer->price_level->label() }}</td>
                                <td class="text-end text-nowrap">
                                    <x-party-balance :amount="$customer->balance" />
                                    @if ($customer->isOverCreditLimit())
                                        <div class="fs-11 text-danger">Over limit of {{ money($customer->credit_limit) }}</div>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($canReceive && $customer->is_active)
                                        <a href="{{ route('shop.payments.create', ['kind' => 'customer', 'customer' => $customer->id]) }}" wire:navigate class="btn btn-sm btn-light" x-tooltip="'Receive payment'" aria-label="Receive payment"><i class="ri-hand-coin-line"></i></a>
                                    @endif
                                    @if ($canManage)
                                        <button type="button" class="btn btn-sm btn-light" wire:click="openCustomerForm({{ $customer->id }})" x-tooltip="'Edit'" aria-label="Edit"><i class="ri-pencil-line"></i></button>
                                        <button type="button" class="btn btn-sm btn-light text-danger" x-tooltip="'Delete'" aria-label="Delete"
                                                x-on:click="BookDepot.confirm({ title: @js("Delete {$customer->name}?"), text: 'Only accounts with no history or class sets can be deleted.', confirmText: 'Delete' }).then(ok => ok && $wire.delete({{ $customer->id }}))">
                                            <i class="ri-delete-bin-line"></i>
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-6">
                                    @if ($search !== '' || $owing)
                                        Nobody matches these filters.
                                    @elseif ($type === 'school')
                                        No schools yet. Add the schools whose booklists you stock or that buy on account.
                                    @else
                                        No customers yet. Add the ones who buy on credit or get wholesale prices; everyone else is a walk-in at the till.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($customers->hasPages())
            <div class="card-footer">{{ $customers->links() }}</div>
        @endif
    </div>

    @include('livewire.shop.customers.partials.form-modal')
</div>
