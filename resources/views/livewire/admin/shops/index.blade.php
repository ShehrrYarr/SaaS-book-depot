<div>
    <x-page-header title="Shops" :breadcrumbs="['Super Admin' => route('admin.dashboard'), 'Shops' => null]">
        <x-slot:actions>
            <a href="{{ route('admin.shops.create') }}" wire:navigate class="btn btn-sm btn-primary">
                <i class="ri-add-line me-1"></i>New shop
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="card-header hstack flex-wrap gap-3">
            <ul class="nav nav-pills gap-1 flex-grow-1" role="tablist">
                @foreach ($filters as $value => $label)
                    <li class="nav-item">
                        <button type="button" wire:click="$set('status', '{{ $value }}')"
                                @class(['nav-link py-1 px-3', 'active' => $status === $value])>{{ $label }}</button>
                    </li>
                @endforeach
            </ul>
            <div class="form-icon">
                <input type="search" class="form-control form-control-icon" placeholder="Search name, code, city, phone"
                       aria-label="Search shops" wire:model.live.debounce.300ms="search">
                <i class="ri-search-2-line text-muted"></i>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <x-table.sort-header column="name" :active="$this->activeSort()" :direction="$direction">Shop</x-table.sort-header>
                            <x-table.sort-header column="city" :active="$this->activeSort()" :direction="$direction">City</x-table.sort-header>
                            <th scope="col">Status</th>
                            <th scope="col">Plan</th>
                            <x-table.sort-header column="expires" :active="$this->activeSort()" :direction="$direction">Expires</x-table.sort-header>
                            <x-table.sort-header column="staff" :active="$this->activeSort()" :direction="$direction" align="end">Staff</x-table.sort-header>
                            <x-table.sort-header column="created" :active="$this->activeSort()" :direction="$direction">Added</x-table.sort-header>
                            <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody wire:loading.class="opacity-50">
                        @forelse ($shops as $shop)
                            <tr wire:key="shop-{{ $shop->id }}">
                                <td>
                                    <a href="{{ route('admin.shops.show', $shop) }}" wire:navigate class="hstack gap-3 text-reset">
                                        <x-shop-avatar :shop="$shop" size="sm" />
                                        <span>
                                            <span class="d-block fw-semibold">{{ $shop->name }}</span>
                                            <span class="d-block fs-12 text-muted">/shop/{{ $shop->slug }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td>{{ $shop->city ?? '—' }}</td>
                                <td class="text-nowrap"><x-shop-status :shop="$shop" /></td>
                                <td>{{ $shop->plan_name ?? '—' }}</td>
                                <td class="text-nowrap">{{ $shop->expires_at?->format('j M Y') ?? 'No expiry' }}</td>
                                <td class="text-end">{{ $shop->users_count }}</td>
                                <td class="text-nowrap text-muted fs-12">{{ $shop->created_at->format('j M Y') }}</td>
                                <td class="text-end">
                                    <a href="{{ route('admin.shops.show', $shop) }}" wire:navigate class="btn btn-sm btn-light">Manage</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-6">
                                    @if (trim($search) !== '' || $status !== '')
                                        No shops match these filters.
                                    @else
                                        No shops yet. <a href="{{ route('admin.shops.create') }}" wire:navigate>Create the first one</a>.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($shops->hasPages())
            <div class="card-footer">{{ $shops->links() }}</div>
        @endif
    </div>
</div>
