<div>
    <x-page-header title="Shop settings" :breadcrumbs="[$shop->name => route('shop.dashboard'), 'Shop settings' => null]" />

    <form wire:submit="save" novalidate>
        <div class="row g-4">
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Business profile</h5>
                        <p class="text-muted fs-13 mb-0 mt-1">Shown on your sign-in page now, and on receipts and invoices once the POS is set up.</p>
                    </div>
                    <div class="card-body">
                        <div class="row g-4">
                            <div class="col-md-7"><x-form.input name="name" label="Shop name" required /></div>
                            <div class="col-md-5">
                                <label class="form-label" for="shop-code">Shop code</label>
                                <input type="text" id="shop-code" class="form-control" value="{{ $shop->slug }}" readonly>
                                <div class="form-text">Set by {{ config('bookdepot.support.name') }}; it’s your sign-in address.</div>
                            </div>
                            <div class="col-md-6"><x-form.input name="phone" label="Phone" type="tel" /></div>
                            <div class="col-md-6"><x-form.input name="email" label="Email" type="email" /></div>
                            <div class="col-md-4"><x-form.input name="city" label="City" /></div>
                            <div class="col-md-8"><x-form.input name="address" label="Address" /></div>
                            <div class="col-md-6"><x-form.input name="ntn" label="NTN" hint="National Tax Number, printed on invoices if set." /></div>
                            <div class="col-md-6"><x-form.input name="strn" label="STRN" hint="Sales tax registration number, if you have one." /></div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Inventory</h5></div>
                    <div class="card-body">
                        <div class="row g-4">
                            <div class="col-md-6">
                                <x-form.input name="lowStockThreshold" label="Default low-stock alert" inputmode="numeric" required
                                              hint="Items without their own alert level are flagged at or below this. 0 turns the default off." />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label d-block">Negative stock</label>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch" id="f-allowNegativeStock" wire:model="allowNegativeStock">
                                    <label class="form-check-label" for="f-allowNegativeStock">Allow selling or removing more than is in stock</label>
                                </div>
                                <div class="form-text">Off is safer: the system stops you when the records show too little stock. Turn on if you often sell before entering purchases.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header hstack">
                        <h5 class="card-title mb-0 flex-grow-1">Sales, tax &amp; credit</h5>
                        <a href="{{ route('shop.settings.printing') }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-printer-line me-1"></i>Print &amp; invoice settings</a>
                    </div>
                    <div class="card-body">
                        <label class="form-label d-block">GST</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="f-taxInclusive" wire:model="taxInclusive">
                            <label class="form-check-label" for="f-taxInclusive">Prices already include GST</label>
                        </div>
                        <div class="form-text mb-4">GST applies only to items given a GST rate on their product page, or to a sale given a rate at the till. Off: GST is added on top of the price. On: it’s worked out of the price.</div>

                        <label class="form-label d-block">Credit limits</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="f-blockOverCreditLimit" wire:model="blockOverCreditLimit">
                            <label class="form-check-label" for="f-blockOverCreditLimit">Refuse credit sales that take a customer over their limit</label>
                        </div>
                        <div class="form-text">Off: the till warns but lets the sale through. Each customer’s or school’s limit is set on their account.</div>
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Logo</h5></div>
                    <div class="card-body">
                        <div class="text-center mb-3">
                            @if ($logo && ! $errors->has('logo'))
                                <img src="{{ $logo->temporaryUrl() }}" alt="New logo preview" class="rounded-3 border object-fit-contain bg-light" style="max-height: 120px; max-width: 100%">
                            @elseif ($shop->logoUrl())
                                <img src="{{ $shop->logoUrl() }}" alt="Current logo" class="rounded-3 border object-fit-contain bg-light" style="max-height: 120px; max-width: 100%">
                            @else
                                <x-shop-avatar :shop="$shop" size="xl" />
                            @endif
                        </div>
                        <input type="file" accept="image/png,image/jpeg,image/webp" wire:model="logo" aria-label="Upload a logo"
                               @class(['form-control', 'is-invalid' => $errors->has('logo')])>
                        @error('logo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">PNG, JPG or WebP, up to 1 MB.
                            @if ($shop->logo_path)
                                <button type="button" class="btn btn-link btn-sm p-0 align-baseline text-danger" wire:click="removeLogo">Remove logo</button>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="text-end">
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save, logo">
                        <span wire:loading wire:target="save" class="spinner-border spinner-border-sm me-1" role="status"></span>
                        Save settings
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
