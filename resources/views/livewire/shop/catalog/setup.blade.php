<div>
    <x-page-header title="Catalog setup" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Products' => route('shop.products.index'), 'Catalog setup' => null]">
        <x-slot:actions>
            <a href="{{ route('shop.categories.index') }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-folders-line me-1"></i>Categories</a>
        </x-slot:actions>
    </x-page-header>

    <ul class="nav nav-tabs mb-4" role="tablist">
        @foreach ($tabs as $key => $definition)
            <li class="nav-item" role="presentation">
                <button type="button" role="tab" wire:click="$set('tab', '{{ $key }}')" aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                        @class(['nav-link', 'active' => $tab === $key])>
                    <i class="{{ $definition['icon'] }} me-1"></i>{{ $definition['label'] }}
                </button>
            </li>
        @endforeach
    </ul>

    @livewire($tabs[$tab]['component'], [], key('setup-'.$tab))
</div>
