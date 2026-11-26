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
