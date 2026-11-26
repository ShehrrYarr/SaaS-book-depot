<div>
    <x-page-header title="New shop" :breadcrumbs="['Super Admin' => route('admin.dashboard'), 'Shops' => route('admin.shops.index'), 'New shop' => null]" />

    <form wire:submit="save" novalidate>
        <div class="row g-4">
            <div class="col-xl-8 vstack gap-4">
                <div class="card mb-0">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Shop details</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-4">
                            <div class="col-md-7">
                                <x-form.input name="name" label="Shop name" required live placeholder="e.g. Al-Noor Book Depot" />
                            </div>
                            <div class="col-md-5">
                                <x-form.input name="slug" label="Shop code" required prefix="/shop/" autocapitalize="none" spellcheck="false"
                                              hint="Staff type this to find their shop; it’s also the shop’s web address." />
                            </div>
                            <div class="col-md-6"><x-form.input name="phone" label="Phone" type="tel" placeholder="0300 1234567" /></div>
                            <div class="col-md-6"><x-form.input name="email" label="Email" type="email" /></div>
                            <div class="col-md-4"><x-form.input name="city" label="City" placeholder="e.g. Lahore" /></div>
                            <div class="col-md-8"><x-form.input name="address" label="Address" /></div>
                            <div class="col-md-6"><x-form.input name="ntn" label="NTN" hint="Optional. Printed on invoices." /></div>
                            <div class="col-md-6"><x-form.input name="strn" label="STRN" hint="Optional. Sales tax registration number." /></div>
                        </div>
                    </div>
                </div>

                <div class="card mb-0">
                    <div class="card-header">
                        <h5 class="card-title mb-0">First Shop Admin account</h5>
                        <p class="text-muted fs-13 mb-0 mt-1">The shop owner or manager. They can add the rest of the staff themselves.</p>
                    </div>
                    <div class="card-body">
                        <div class="row g-4">
                            <div class="col-md-6"><x-form.input name="adminName" label="Name" required /></div>
                            <div class="col-md-6"><x-form.input name="adminEmail" label="Email (used to sign in)" type="email" required autocomplete="off" /></div>
                            <div class="col-md-6">
                                <label class="form-label" for="f-adminPassword">Password<span class="text-danger ms-1">*</span></label>
                                <div class="input-group has-validation">
                                    <input type="text" id="f-adminPassword" wire:model="adminPassword" autocomplete="new-password"
                                           @class(['form-control font-monospace', 'is-invalid' => $errors->has('adminPassword')])>
                                    <button type="button" class="btn btn-light" wire:click="regeneratePassword" x-tooltip="'Generate a new password'">
                                        <i class="ri-refresh-line"></i>
                                    </button>
                                    @error('adminPassword') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-text">Share it with the shop admin; they can change it after signing in.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-4 vstack gap-4">
                <div class="card mb-0">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Subscription</h5>
                    </div>
                    <div class="card-body vstack gap-4">
                        <div>
                            <span class="form-label d-block">Status</span>
                            <div class="btn-group w-100" role="group" aria-label="Subscription status">
                                @foreach ($statuses as $option)
                                    <input type="radio" class="btn-check" id="status-{{ $option->value }}" value="{{ $option->value }}" wire:model.live="status">
                                    <label class="btn btn-outline-primary" for="status-{{ $option->value }}">{{ $option->label() }}</label>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <x-form.input name="planName" label="Plan" list="plan-options" />
                            <datalist id="plan-options">
                                @foreach ($plans as $plan) <option value="{{ $plan }}"></option> @endforeach
                            </datalist>
                        </div>

                        <div>
                            <label class="form-label" for="f-expiresAt">Access until</label>
                            <div wire:ignore x-data="datePicker()">
                                <input type="text" id="f-expiresAt" class="form-control" placeholder="dd/mm/yyyy" autocomplete="off" wire:model="expiresAt">
                            </div>
                            @error('expiresAt') <div class="text-danger fs-12 mt-1">{{ $message }}</div> @enderror
                            <div class="form-text">Staff see a renewal banner in the last {{ \App\Models\Shop::EXPIRY_WARNING_DAYS }} days. Leave empty for no expiry.</div>
                        </div>
                    </div>
                </div>

                <div class="card mb-0">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Logo</h5>
                    </div>
                    <div class="card-body">
                        @if ($logo && ! $errors->has('logo'))
                            <img src="{{ $logo->temporaryUrl() }}" alt="Logo preview" class="rounded-3 border mb-3 object-fit-contain bg-light" style="max-height: 96px; max-width: 100%">
                        @endif
                        <input type="file" accept="image/png,image/jpeg,image/webp" wire:model="logo" aria-label="Shop logo"
                               @class(['form-control', 'is-invalid' => $errors->has('logo')])>
                        @error('logo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text" wire:loading.remove wire:target="logo">Optional. PNG, JPG or WebP, up to 1 MB. Shown on the shop’s login page.</div>
                        <div class="form-text" wire:loading wire:target="logo">Uploading…</div>
                    </div>
                </div>

                <div class="card mb-0">
                    <div class="card-body">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="f-starterCategories" wire:model="starterCategories">
                            <label class="form-check-label" for="f-starterCategories">Start with book-depot categories</label>
                        </div>
                        <div class="form-text">Textbooks, Notebooks &amp; Registers, Pens &amp; Pencils, Uniforms and more, with subcategories. The shop can change them. Units and classes are always added.</div>
                    </div>
                </div>

                <div class="hstack gap-2 justify-content-end">
                    <a href="{{ route('admin.shops.index') }}" wire:navigate class="btn btn-light">Cancel</a>
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save, logo">
                        <span wire:loading wire:target="save" class="spinner-border spinner-border-sm me-1" role="status"></span>
                        Create shop
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
