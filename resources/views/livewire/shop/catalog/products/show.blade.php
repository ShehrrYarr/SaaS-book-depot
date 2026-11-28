<div>
    <x-page-header :title="$product->name" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Products' => route('shop.products.index'), $product->name => null]">
        <x-slot:actions>
            @can('stock.adjust')
                @if ($product->track_stock && $product->is_active)
                    <a href="{{ route('shop.adjustments.create', ['product' => $product->id]) }}" wire:navigate class="btn btn-sm btn-light">
                        <i class="ri-scales-3-line me-1"></i>Adjust stock
                    </a>
                @endif
            @endcan
            <a href="{{ route('shop.labels.index', ['product' => $product->id]) }}" wire:navigate class="btn btn-sm btn-light">
                <i class="ri-barcode-box-line me-1"></i>Print labels
            </a>
            @can('products.manage')
                <a href="{{ route('shop.products.edit', $product) }}" wire:navigate class="btn btn-sm btn-primary">
                    <i class="ri-pencil-line me-1"></i>Edit
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @unless ($product->is_active)
        <div class="alert alert-secondary hstack gap-3 py-2" role="alert">
            <i class="ri-archive-line fs-5"></i>
            <span class="flex-grow-1">This item is archived: it can’t be sold, and its history is kept.</span>
            @can('products.manage')
                <button type="button" class="btn btn-sm btn-light" wire:click="restore">Restore</button>
            @endcan
        </div>
    @endunless

    <div class="row g-4">
        <div class="col-xxl-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">{{ $product->hasOptions() ? 'Variants' : 'Prices and stock' }}</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr class="fs-13">
                                    @if ($product->hasOptions()) <th scope="col">{{ implode(' / ', $product->optionNames()) }}</th> @endif
                                    <th scope="col">SKU</th>
                                    <th scope="col">Sold as</th>
                                    <th scope="col">Barcode</th>
                                    <th scope="col" class="text-end">Retail</th>
                                    <th scope="col" class="text-end">Wholesale</th>
                                    <th scope="col" class="text-end">School</th>
                                    @if ($product->track_stock) <th scope="col" class="text-end">In stock</th> @endif
                                    @if ($canSeeCost) <th scope="col" class="text-end">Avg. cost</th> @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($product->variants as $variant)
                                    @php($onHand = $variant->onHand())
                                    @php($threshold = $variant->effectiveLowStockThreshold())
                                    @foreach ($variant->units as $unit)
                                        <tr wire:key="unit-{{ $unit->id }}" @class(['opacity-50' => ! $variant->is_active])>
                                            @if ($loop->first)
                                                @if ($product->hasOptions())
                                                    <td rowspan="{{ $variant->units->count() }}" class="fw-semibold">
                                                        {{ $variant->label() }}
                                                        @unless ($variant->is_active) <span class="badge bg-secondary-subtle text-secondary ms-1">Off</span> @endunless
                                                    </td>
                                                @endif
                                                <td rowspan="{{ $variant->units->count() }}" class="font-monospace fs-13">{{ $variant->sku }}</td>
                                            @endif
                                            <td class="fs-13">{{ $unit->label() }}</td>
                                            <td class="font-monospace fs-13">{{ $unit->barcode ?? '—' }}</td>
                                            <td class="text-end">{{ money($unit->retail_price) }}</td>
                                            <td class="text-end text-muted">{{ $unit->wholesale_price !== null ? money($unit->wholesale_price) : 'Retail' }}</td>
                                            <td class="text-end text-muted">{{ $unit->school_price !== null ? money($unit->school_price) : 'Retail' }}</td>
                                            @if ($loop->first && $product->track_stock)
                                                <td rowspan="{{ $variant->units->count() }}" class="text-end text-nowrap">
                                                    <span @class(['fw-semibold', 'text-danger' => (float) $onHand <= 0, 'text-warning' => (float) $onHand > 0 && (float) $threshold > 0 && (float) $onHand <= (float) $threshold])>
                                                        {{ qty($onHand) }}
                                                    </span>
                                                    <span class="text-muted fs-12">{{ $product->baseUnit->short_name }}</span>
                                                    @if ((float) $threshold > 0) <div class="fs-11 text-muted">alert at {{ qty($threshold) }}</div> @endif
                                                </td>
                                            @endif
                                            @if ($loop->first && $canSeeCost)
                                                <td rowspan="{{ $variant->units->count() }}" class="text-end">
                                                    {{ money($variant->avg_cost) }}
                                                    @if ($variant->cost_price !== null && (float) $variant->cost_price !== (float) $variant->avg_cost)
                                                        <div class="fs-11 text-muted">usual {{ money($variant->cost_price) }}</div>
                                                    @endif
                                                </td>
                                            @endif
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            @if ($product->track_stock)
                <div class="card">
                    <div class="card-header hstack flex-wrap gap-3">
                        <h5 class="card-title mb-0 flex-grow-1">Stock history</h5>
                        @if ($product->variants->count() > 1)
                            <select class="form-select form-select-sm w-auto" wire:model.live="variantFilter" aria-label="Filter by variant">
                                <option value="">All variants</option>
                                @foreach ($product->variants as $variant)
                                    <option value="{{ $variant->id }}">{{ $variant->label() }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr class="fs-13">
                                        <th scope="col" class="ps-4">Date</th>
                                        @if ($product->hasOptions()) <th scope="col">Variant</th> @endif
                                        <th scope="col">What</th>
                                        <th scope="col" class="text-end">In / out</th>
                                        <th scope="col" class="text-end">Balance</th>
                                        @if ($canSeeCost) <th scope="col" class="text-end">Cost each</th> @endif
                                        <th scope="col" class="pe-4">By</th>
                                    </tr>
                                </thead>
                                <tbody wire:loading.class="opacity-50">
                                    @forelse ($movements as $movement)
                                        <tr wire:key="movement-{{ $movement->id }}" class="fs-13">
                                            <td class="ps-4 text-nowrap">{{ $movement->created_at->format('j M Y, g:i a') }}</td>
                                            @if ($product->hasOptions()) <td>{{ $movement->variant->label() }}</td> @endif
                                            <td>
                                                <span class="badge {{ $movement->type->badgeClass() }}">{{ $movement->type->label() }}</span>
                                                @include('livewire.shop.partials.document-link', ['document' => $movement->reference])
                                                @if ($movement->note) <div class="text-muted fs-12">{{ $movement->note }}</div> @endif
                                            </td>
                                            <td @class(['text-end text-nowrap fw-semibold', 'text-success' => $movement->isIncoming(), 'text-danger' => ! $movement->isIncoming()])>
                                                {{ $movement->isIncoming() ? '+' : '' }}{{ qty($movement->quantity) }}
                                                @if ($movement->enteredAs()) <div class="fs-11 text-muted fw-normal">{{ $movement->enteredAs() }}</div> @endif
                                            </td>
                                            <td class="text-end">{{ qty($movement->balance_after) }}</td>
                                            @if ($canSeeCost) <td class="text-end">{{ money($movement->unit_cost) }}</td> @endif
                                            <td class="pe-4 text-muted">{{ $movement->user?->name ?? 'System' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="7" class="text-center text-muted py-5">No stock movements yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @if ($movements->hasPages())
                        <div class="card-footer">{{ $movements->links() }}</div>
                    @endif
                </div>
            @endif
        </div>

        <div class="col-xxl-4">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">Details</h5></div>
                <div class="card-body">
                    <div class="mx-auto mb-3" style="max-width: 18rem">
                        <x-product-picture :product="$product" size="lg" class="border" />
                    </div>
                    @php($ownPictures = $product->variants->whereNotNull('image_path'))
                    @if ($ownPictures->isNotEmpty())
                        <div class="hstack flex-wrap justify-content-center gap-3 mb-3">
                            @foreach ($ownPictures as $variant)
                                <div class="text-center" wire:key="picture-{{ $variant->id }}">
                                    <x-product-picture :product="$product" :variant="$variant" size="md" class="border" />
                                    <div class="fs-11 text-muted mt-1">{{ $variant->label() }}</div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    <dl class="row mb-0 fs-13">
                        <dt class="col-5 text-muted fw-normal">Category</dt><dd class="col-7">{{ $product->category->fullName() }}</dd>
                        <dt class="col-5 text-muted fw-normal">Publisher / brand</dt><dd class="col-7">{{ $product->brand?->name ?? '—' }}</dd>
                        <dt class="col-5 text-muted fw-normal">Class</dt><dd class="col-7">{{ $product->grade?->name ?? '—' }}</dd>
                        <dt class="col-5 text-muted fw-normal">Subject</dt><dd class="col-7">{{ $product->subject ?? '—' }}</dd>
                        <dt class="col-5 text-muted fw-normal">Edition</dt><dd class="col-7">{{ $product->edition ?? '—' }}</dd>
                        <dt class="col-5 text-muted fw-normal">ISBN</dt><dd class="col-7 font-monospace">{{ $product->isbn ?? '—' }}</dd>
                        <dt class="col-5 text-muted fw-normal">Base unit</dt><dd class="col-7">{{ $product->baseUnit->name }}</dd>
                        <dt class="col-5 text-muted fw-normal">GST</dt><dd class="col-7">{{ $product->tax_rate !== null ? qty($product->tax_rate).'%' : 'None' }}</dd>
                        <dt class="col-5 text-muted fw-normal">Stock</dt><dd class="col-7">{{ $product->track_stock ? 'Tracked' : 'Not tracked' }}</dd>
                        @if ($product->description)
                            <dt class="col-12 text-muted fw-normal mt-2">Notes</dt><dd class="col-12 mb-0">{{ $product->description }}</dd>
                        @endif
                    </dl>
                </div>
            </div>

            @can('products.manage')
                <div class="card">
                    <div class="card-body vstack gap-2">
                        @if ($product->is_active)
                            <button type="button" class="btn btn-light text-start"
                                    x-on:click="BookDepot.confirm({ title: 'Archive this item?', text: 'It can’t be sold until restored. Its stock history is kept.', confirmText: 'Archive' }).then(ok => ok && $wire.archive())">
                                <i class="ri-archive-line me-2"></i>Archive item
                            </button>
                        @endif
                        <button type="button" class="btn btn-light text-start text-danger"
                                x-on:click="BookDepot.confirm({ title: @js("Delete {$product->name}?"), text: 'Only items that have never had stock or been in a class set can be deleted. This can’t be undone.', confirmText: 'Delete' }).then(ok => ok && $wire.delete())">
                            <i class="ri-delete-bin-line me-2"></i>Delete item
                        </button>
                    </div>
                </div>
            @endcan
        </div>
    </div>
</div>
