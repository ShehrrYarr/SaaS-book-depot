<div>
    <x-page-header :title="$product ? 'Edit item' : 'New item'"
                   :breadcrumbs="array_filter([
                       $currentShop->name => route('shop.dashboard'),
                       'Products' => route('shop.products.index'),
                       ($product?->name ?? '') => $product ? route('shop.products.show', $product) : null,
                       ($product ? 'Edit' : 'New item') => null,
                   ], fn ($url, $label) => $label !== '', ARRAY_FILTER_USE_BOTH)">
        <x-slot:actions>
            <button type="submit" form="product-form" class="btn btn-sm btn-primary" wire:loading.attr="disabled" wire:target="save">
                <i class="ri-save-3-line me-1"></i>{{ $product ? 'Save changes' : 'Add item' }}
            </button>
        </x-slot:actions>
    </x-page-header>

    @if ($errors->any())
        <div class="alert alert-danger py-2 fs-13" role="alert">
            <i class="ri-error-warning-line me-1"></i>Please check the highlighted {{ Str::plural('field', $errors->count()) }}.
        </div>
    @endif

    <form id="product-form" wire:submit="save" novalidate>
        <div class="row g-4">
            <div class="col-xxl-8">
                {{-- Details --}}
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Details</h5></div>
                    <div class="card-body">
                        <div class="row g-4">
                            <div class="col-12">
                                <x-form.input name="name" label="Item name" required maxlength="160"
                                              hint="As it should read on receipts, e.g. “Oxford Modern English 5” or “School shirt”." />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="f-category_id">Category<span class="text-danger ms-1">*</span></label>
                                <select id="f-category_id" wire:model="category_id" @class(['form-select', 'is-invalid' => $errors->has('category_id')])>
                                    <option value="">Choose a category</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                                        @foreach ($category->children as $child)
                                            <option value="{{ $child->id }}">&nbsp;&nbsp;&nbsp;{{ $child->name }}</option>
                                        @endforeach
                                    @endforeach
                                </select>
                                @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                @if ($categories->isEmpty())
                                    <div class="form-text">No categories yet. <a href="{{ route('shop.categories.index') }}" wire:navigate>Add some first</a>.</div>
                                @endif
                            </div>
                            <div class="col-md-6">
                                <x-form.input name="brand" label="Publisher / brand" list="brand-options" autocomplete="off" maxlength="100"
                                              hint="Type a new name to add it." />
                                <datalist id="brand-options">
                                    @foreach ($brands as $brandName) <option value="{{ $brandName }}"></option> @endforeach
                                </datalist>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="f-grade_id">Class</label>
                                <select id="f-grade_id" wire:model="grade_id" @class(['form-select', 'is-invalid' => $errors->has('grade_id')])>
                                    <option value="">Not class-specific</option>
                                    @foreach ($grades as $grade)
                                        <option value="{{ $grade->id }}">{{ $grade->name }}</option>
                                    @endforeach
                                </select>
                                @error('grade_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4">
                                <x-form.input name="subject" label="Subject" list="subject-options" autocomplete="off" maxlength="60" />
                                <datalist id="subject-options">
                                    @foreach ($subjects as $subjectName) <option value="{{ $subjectName }}"></option> @endforeach
                                </datalist>
                            </div>
                            <div class="col-md-4"><x-form.input name="edition" label="Edition" maxlength="40" hint="e.g. 2026 or 3rd" /></div>
                            <div class="col-md-6">
                                <x-form.input name="isbn" label="ISBN" maxlength="20" inputmode="numeric" hint="Searchable at the till. Dashes are fine." />
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="f-description">Notes</label>
                                <textarea id="f-description" rows="2" wire:model="description" maxlength="2000"
                                          @class(['form-control', 'is-invalid' => $errors->has('description')])></textarea>
                                @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Prices and stock --}}
                <div class="card">
                    <div class="card-header hstack flex-wrap gap-3">
                        <div class="flex-grow-1">
                            <h5 class="card-title mb-0">Prices and stock</h5>
                            <p class="text-muted fs-13 mb-0 mt-1">Leave SKU and barcode empty to generate them. Blank wholesale or school prices use the retail price.</p>
                        </div>
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="f-has_options" wire:model.live="has_options">
                            <label class="form-check-label" for="f-has_options">Comes in sizes, colours or other options</label>
                        </div>
                    </div>
                    <div class="card-body">
                        @error('has_options') <div class="alert alert-warning py-2 fs-13">{{ $message }}</div> @enderror

                        @if ($has_options)
                            <div class="vstack gap-3 mb-4">
                                @foreach ($options as $i => $option)
                                    <div class="row g-2 align-items-start" wire:key="option-{{ $i }}">
                                        <div class="col-sm-4">
                                            <input type="text" list="option-name-suggestions" placeholder="Option, e.g. Size" aria-label="Option {{ $i + 1 }} name"
                                                   wire:model.blur="options.{{ $i }}.name" maxlength="30"
                                                   @class(['form-control', 'is-invalid' => $errors->has("options.$i.name")])>
                                            @error("options.$i.name") <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                        <div class="col">
                                            <input type="text" placeholder="Values, separated by commas, e.g. 20, 22, 24, 26" aria-label="Option {{ $i + 1 }} values"
                                                   wire:model="options.{{ $i }}.values" wire:keydown.enter.prevent="generateVariants"
                                                   @class(['form-control', 'is-invalid' => $errors->has("options.$i.values")])>
                                            @error("options.$i.values") <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                        @if (count($options) > 1)
                                            <div class="col-auto">
                                                <button type="button" class="btn btn-light" wire:click="removeOption({{ $i }})" x-tooltip="'Remove this option'" aria-label="Remove option">
                                                    <i class="ri-delete-bin-line"></i>
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                                <datalist id="option-name-suggestions">
                                    @foreach (\App\Models\Product::OPTION_SUGGESTIONS as $suggestion) <option value="{{ $suggestion }}"></option> @endforeach
                                </datalist>
                                @error('options') <div class="text-danger fs-13">{{ $message }}</div> @enderror
                                <div class="hstack flex-wrap gap-2">
                                    <button type="button" class="btn btn-sm btn-primary" wire:click="generateVariants">
                                        <i class="ri-magic-line me-1"></i>Create variants
                                    </button>
                                    @if (count($options) < \App\Models\Product::MAX_OPTIONS)
                                        <button type="button" class="btn btn-sm btn-light" wire:click="addOption"><i class="ri-add-line me-1"></i>Add another option</button>
                                    @endif
                                    <span class="fs-12 text-muted">Adds a row for every combination that isn’t listed yet.</span>
                                </div>
                            </div>

                            <div class="hstack flex-wrap gap-2 mb-2">
                                <span class="fw-semibold flex-grow-1">{{ count($variants) }} {{ Str::plural('variant', count($variants)) }}</span>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" role="switch" id="f-showLevelPrices" wire:model.live="showLevelPrices">
                                    <label class="form-check-label fs-13" for="f-showLevelPrices">Wholesale &amp; school prices</label>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-2">
                                    <thead class="table-light">
                                        <tr class="fs-12 text-nowrap">
                                            <th scope="col" style="width: 3.25rem">Picture</th>
                                            @foreach ($optionNames as $optionName) <th scope="col" style="min-width: 6rem">{{ $optionName }}</th> @endforeach
                                            <th scope="col" style="min-width: 7rem">SKU</th>
                                            <th scope="col" style="min-width: 8.5rem">Barcode</th>
                                            @if ($canSeeCost)
                                                <th scope="col" style="min-width: 5.5rem">Cost
                                                    <button type="button" class="btn btn-link btn-sm p-0" wire:click="fillDown('cost_price')" x-tooltip="'Copy the first row to all'" aria-label="Copy cost to all"><i class="ri-arrow-down-double-line"></i></button>
                                                </th>
                                            @endif
                                            <th scope="col" style="min-width: 5.5rem">Retail<span class="text-danger">*</span>
                                                <button type="button" class="btn btn-link btn-sm p-0" wire:click="fillDown('retail_price')" x-tooltip="'Copy the first row to all'" aria-label="Copy retail price to all"><i class="ri-arrow-down-double-line"></i></button>
                                            </th>
                                            @if ($showLevelPrices)
                                                <th scope="col" style="min-width: 5.5rem">Wholesale
                                                    <button type="button" class="btn btn-link btn-sm p-0" wire:click="fillDown('wholesale_price')" x-tooltip="'Copy the first row to all'" aria-label="Copy wholesale price to all"><i class="ri-arrow-down-double-line"></i></button>
                                                </th>
                                                <th scope="col" style="min-width: 5.5rem">School
                                                    <button type="button" class="btn btn-link btn-sm p-0" wire:click="fillDown('school_price')" x-tooltip="'Copy the first row to all'" aria-label="Copy school price to all"><i class="ri-arrow-down-double-line"></i></button>
                                                </th>
                                            @endif
                                            @if ($track_stock)
                                                <th scope="col" style="min-width: 5rem">Alert at
                                                    <button type="button" class="btn btn-link btn-sm p-0" wire:click="fillDown('low_stock_threshold')" x-tooltip="'Copy the first row to all'" aria-label="Copy alert level to all"><i class="ri-arrow-down-double-line"></i></button>
                                                </th>
                                                <th scope="col" style="min-width: 5rem">{{ $product ? 'Stock' : 'Opening' }}</th>
                                            @endif
                                            <th scope="col"><span class="visually-hidden">Actions</span></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($variants as $i => $row)
                                            <tr wire:key="variant-{{ $row['key'] }}" @class(['opacity-50' => ! $row['is_active']])>
                                                @php($rowUpload = $variantPictures[$row['key']] ?? null)
                                                @php($rowUrl = $rowUpload && ! $errors->has('variantPictures.'.$row['key']) ? $rowUpload->temporaryUrl() : (in_array($row['key'], $removedVariantPictures, true) ? null : ($row['image_url'] ?? null)))
                                                <td>
                                                    <div class="position-relative d-inline-block" x-data="picturePicker(@js('variantPictures.'.$row['key']))">
                                                        <label class="d-block mb-0 cursor-pointer" x-tooltip="@js($rowUrl ? 'Change this variant’s picture' : 'Give this variant its own picture')">
                                                            @if ($rowUrl)
                                                                <img src="{{ $rowUrl }}" alt="" class="bd-pic bd-pic-sm border">
                                                            @else
                                                                <span class="bd-pic bd-pic-sm text-muted" style="border: 1px dashed var(--bs-border-color)"><i class="ri-image-add-line fs-16"></i></span>
                                                            @endif
                                                            <input type="file" class="visually-hidden" accept="image/jpeg,image/png,image/webp" x-on:change="pick($event)" aria-label="Picture for this variant">
                                                        </label>
                                                        <span class="position-absolute top-50 start-50 translate-middle spinner-border spinner-border-sm text-primary" x-show="busy" x-cloak role="status"></span>
                                                        @if ($rowUrl)
                                                            <button type="button" class="btn btn-link p-0 lh-1 text-danger position-absolute top-0 start-100 translate-middle" wire:click="clearVariantPicture(@js($row['key']))" aria-label="Remove this variant’s picture">
                                                                <i class="ri-close-circle-fill fs-16"></i>
                                                            </button>
                                                        @endif
                                                        <div class="text-danger fs-11 text-wrap" style="max-width: 8rem" x-show="error" x-text="error" x-cloak></div>
                                                    </div>
                                                    @error('variantPictures.'.$row['key']) <div class="text-danger fs-11 text-wrap" style="max-width: 8rem">{{ $message }}</div> @enderror
                                                </td>
                                                @foreach ($optionNames as $n => $optionName)
                                                    <td><x-form.cell name="variants.{{ $i }}.option{{ $n + 1 }}" :label="$optionName" maxlength="60" /></td>
                                                @endforeach
                                                <td><x-form.cell name="variants.{{ $i }}.sku" label="SKU" placeholder="Auto" maxlength="40" /></td>
                                                <td><x-form.cell name="variants.{{ $i }}.barcode" label="Barcode" placeholder="Auto" maxlength="40" /></td>
                                                @if ($canSeeCost)
                                                    <td><x-form.cell name="variants.{{ $i }}.cost_price" label="Cost price" inputmode="decimal" /></td>
                                                @endif
                                                <td><x-form.cell name="variants.{{ $i }}.retail_price" label="Retail price" inputmode="decimal" /></td>
                                                @if ($showLevelPrices)
                                                    <td><x-form.cell name="variants.{{ $i }}.wholesale_price" label="Wholesale price" inputmode="decimal" /></td>
                                                    <td><x-form.cell name="variants.{{ $i }}.school_price" label="School price" inputmode="decimal" /></td>
                                                @endif
                                                @if ($track_stock)
                                                    <td><x-form.cell name="variants.{{ $i }}.low_stock_threshold" label="Low-stock alert" inputmode="decimal" :placeholder="$shopThreshold" /></td>
                                                    <td>
                                                        @if ($row['id'])
                                                            <span class="fs-13">{{ qty($row['on_hand'] ?? 0) }}</span>
                                                        @else
                                                            <x-form.cell name="variants.{{ $i }}.opening_stock" label="Opening stock" inputmode="decimal" placeholder="0" />
                                                        @endif
                                                    </td>
                                                @endif
                                                <td class="text-end text-nowrap">
                                                    @if ($row['in_use'])
                                                        <div class="form-check form-switch mb-0 d-inline-block" x-tooltip="'Sell this variant'">
                                                            <input class="form-check-input" type="checkbox" role="switch" aria-label="Active" wire:model.live="variants.{{ $i }}.is_active">
                                                        </div>
                                                    @elseif (count($variants) > 1)
                                                        <button type="button" class="btn btn-sm btn-light text-danger" wire:click="removeVariant({{ $i }})" x-tooltip="'Remove'" aria-label="Remove variant">
                                                            <i class="ri-close-line"></i>
                                                        </button>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="hstack flex-wrap gap-2">
                                <button type="button" class="btn btn-sm btn-light" wire:click="addVariant"><i class="ri-add-line me-1"></i>Add a row</button>
                                <span class="fs-12 text-muted">A variant without its own picture shows the item’s.</span>
                            </div>
                        @else
                            <div class="row g-4">
                                <div class="col-md-6"><x-form.input name="variants.0.sku" label="SKU" placeholder="Generated if empty" maxlength="40" /></div>
                                <div class="col-md-6"><x-form.input name="variants.0.barcode" label="Barcode" placeholder="Generated if empty" maxlength="40"
                                                                    hint="Scan the item’s own barcode here, or leave empty to print our labels." /></div>
                                @if ($canSeeCost)
                                    <div class="col-sm-6 col-lg-3"><x-form.input name="variants.0.cost_price" label="Cost price" prefix="Rs." inputmode="decimal" /></div>
                                @endif
                                <div class="col-sm-6 col-lg-3"><x-form.input name="variants.0.retail_price" label="Retail price" prefix="Rs." inputmode="decimal" required /></div>
                                <div class="col-sm-6 col-lg-3"><x-form.input name="variants.0.wholesale_price" label="Wholesale price" prefix="Rs." inputmode="decimal" /></div>
                                <div class="col-sm-6 col-lg-3"><x-form.input name="variants.0.school_price" label="School price" prefix="Rs." inputmode="decimal" /></div>
                                @if ($track_stock)
                                    <div class="col-sm-6 col-lg-4">
                                        <x-form.input name="variants.0.low_stock_threshold" label="Low-stock alert at" inputmode="decimal" :placeholder="'Shop default ('.$shopThreshold.')'"
                                                      hint="Flagged as low stock at or below this." />
                                    </div>
                                    <div class="col-sm-6 col-lg-4">
                                        @if ($variants[0]['id'] ?? null)
                                            <label class="form-label" for="f-onhand">In stock</label>
                                            <input type="text" id="f-onhand" class="form-control" readonly value="{{ qty($variants[0]['on_hand'] ?? 0) }} {{ $baseUnit?->short_name }}">
                                            <div class="form-text">Change stock with an adjustment.</div>
                                        @else
                                            <x-form.input name="variants.0.opening_stock" label="Opening stock" inputmode="decimal" placeholder="0"
                                                          :hint="'In '.($baseUnit ? Str::plural(Str::lower($baseUnit->name)) : 'base units').', valued at the cost price.'" />
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Packs --}}
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Packs</h5>
                        <p class="text-muted fs-13 mb-0 mt-1">
                            Also sold by the dozen, box or ream? Add each pack with its price. Stock is still counted in
                            {{ $baseUnit ? Str::plural(Str::lower($baseUnit->name)) : 'base units' }}.
                        </p>
                    </div>
                    <div class="card-body">
                        @if ($packs)
                            @php($singleVariant = count($variants) === 1)
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-2">
                                    <thead class="table-light">
                                        <tr class="fs-12 text-nowrap">
                                            <th scope="col" style="min-width: 8rem">Pack</th>
                                            <th scope="col" style="min-width: 7rem">Contains</th>
                                            @if ($singleVariant) <th scope="col" style="min-width: 8.5rem">Barcode</th> @endif
                                            <th scope="col" style="min-width: 6rem">Retail<span class="text-danger">*</span></th>
                                            <th scope="col" style="min-width: 6rem">Wholesale</th>
                                            <th scope="col" style="min-width: 6rem">School</th>
                                            <th scope="col"><span class="visually-hidden">Actions</span></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($packs as $i => $pack)
                                            <tr wire:key="pack-{{ $pack['key'] }}">
                                                <td>
                                                    <select wire:model.live="packs.{{ $i }}.unit_id" aria-label="Pack unit"
                                                            @class(['form-select form-select-sm', 'is-invalid' => $errors->has("packs.$i.unit_id")])>
                                                        <option value="">Choose</option>
                                                        @foreach ($units as $unit)
                                                            @continue($unit->id === (int) $base_unit_id)
                                                            <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                                        @endforeach
                                                    </select>
                                                    @error("packs.$i.unit_id") <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                </td>
                                                <td>
                                                    <div class="input-group input-group-sm has-validation">
                                                        <input type="text" inputmode="decimal" wire:model.blur="packs.{{ $i }}.factor" aria-label="Pack size"
                                                               @class(['form-control', 'is-invalid' => $errors->has("packs.$i.factor")])>
                                                        <span class="input-group-text">{{ $baseUnit?->short_name }}</span>
                                                        @error("packs.$i.factor") <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                    </div>
                                                </td>
                                                @if ($singleVariant)
                                                    <td><x-form.cell name="packs.{{ $i }}.barcode" label="Pack barcode" placeholder="Auto" maxlength="40" /></td>
                                                @endif
                                                <td><x-form.cell name="packs.{{ $i }}.retail_price" label="Pack retail price" inputmode="decimal" /></td>
                                                <td><x-form.cell name="packs.{{ $i }}.wholesale_price" label="Pack wholesale price" inputmode="decimal" /></td>
                                                <td><x-form.cell name="packs.{{ $i }}.school_price" label="Pack school price" inputmode="decimal" /></td>
                                                <td class="text-end">
                                                    <button type="button" class="btn btn-sm btn-light text-danger" wire:click="removePack({{ $i }})" x-tooltip="'Remove pack'" aria-label="Remove pack">
                                                        <i class="ri-close-line"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @unless ($singleVariant)
                                <div class="form-text mb-3">Pack prices apply to every variant. Each variant’s packs get their own barcode automatically.</div>
                            @endunless
                        @endif
                        @if (count($packs) < \App\Services\Catalog\SaveProduct::MAX_PACKS)
                            <button type="button" class="btn btn-sm btn-light" wire:click="addPack"><i class="ri-add-line me-1"></i>Add a pack</button>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-xxl-4">
                @php($previewUrl = $picture && ! $errors->has('picture') ? $picture->temporaryUrl() : ($removePicture ? null : $product?->imageUrl()))
                @php($previewItem = new \App\Models\Product(['name' => $name, 'category_id' => $category_id !== '' ? (int) $category_id : null]))
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Picture</h5></div>
                    <div class="card-body" x-data="picturePicker('picture')">
                        <div class="position-relative mx-auto" style="max-width: 18rem">
                            <x-product-picture :product="$previewItem" :url="$previewUrl" size="lg" class="border" />
                            <div class="position-absolute top-0 start-0 w-100 h-100" x-show="busy" x-cloak>
                                <div class="w-100 h-100 d-flex align-items-center justify-content-center gap-2 bg-body bg-opacity-75 rounded-3">
                                    <span class="spinner-border spinner-border-sm" role="status"></span><span class="fs-13" x-text="progress + '%'"></span>
                                </div>
                            </div>
                        </div>
                        <div class="hstack gap-2 mt-3">
                            <label class="btn btn-light flex-grow-1 mb-0">
                                <i class="ri-camera-line me-1"></i>{{ $previewUrl ? 'Change the picture' : 'Add a picture' }}
                                <input type="file" class="visually-hidden" accept="image/jpeg,image/png,image/webp" x-on:change="pick($event)">
                            </label>
                            @if ($previewUrl)
                                <button type="button" class="btn btn-light text-danger" wire:click="clearPicture" x-tooltip="'Remove the picture'" aria-label="Remove the picture">
                                    <i class="ri-delete-bin-line"></i>
                                </button>
                            @endif
                        </div>
                        <div class="text-danger fs-13 mt-2" x-show="error" x-text="error" x-cloak></div>
                        @error('picture') <div class="text-danger fs-13 mt-2">{{ $message }}</div> @enderror
                        <div class="form-text">
                            Shown at the till. On a phone this can take a photo. Without one, the till shows a cover in the category’s colour.
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Selling</h5></div>
                    <div class="card-body vstack gap-4">
                        <div>
                            <label class="form-label" for="f-base_unit_id">Base unit<span class="text-danger ms-1">*</span></label>
                            <select id="f-base_unit_id" wire:model.live="base_unit_id" @class(['form-select', 'is-invalid' => $errors->has('base_unit_id')])>
                                @foreach ($units as $unit)
                                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                @endforeach
                            </select>
                            @error('base_unit_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">The smallest unit you sell; stock is counted in it.</div>
                        </div>
                        <x-form.input name="tax_rate" label="GST %" inputmode="decimal" maxlength="6" hint="Leave empty if you don’t charge sales tax on this item." />
                        <div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="f-track_stock" wire:model.live="track_stock">
                                <label class="form-check-label" for="f-track_stock">Track stock</label>
                            </div>
                            @error('track_stock') <div class="text-danger fs-12">{{ $message }}</div> @enderror
                            <div class="form-text">Turn off for services such as book covering or photocopies.</div>
                        </div>
                        <div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="f-is_active" wire:model="is_active">
                                <label class="form-check-label" for="f-is_active">Active</label>
                            </div>
                            <div class="form-text">Archived items can’t be sold but keep their history.</div>
                        </div>
                    </div>
                </div>

                <div class="hstack gap-2 justify-content-end">
                    <a href="{{ $product ? route('shop.products.show', $product) : route('shop.products.index') }}" wire:navigate class="btn btn-light">Cancel</a>
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading wire:target="save" class="spinner-border spinner-border-sm me-1" role="status"></span>
                        {{ $product ? 'Save changes' : 'Add item' }}
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
