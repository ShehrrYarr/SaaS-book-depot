{{-- Add/edit supplier (App\Livewire\Shop\Suppliers\Concerns\EditsSupplier). --}}
@if ($showSupplierForm)
    <x-modal :title="$editingSupplierId ? 'Edit supplier' : 'Add supplier'" close="closeSupplierForm" size="modal-lg">
        <form wire:submit="saveSupplier" novalidate>
            <div class="modal-body">
                <div class="row g-4">
                    <div class="col-12"><x-form.input name="supplierForm.name" label="Supplier name" required maxlength="160" hint="Publisher, distributor or wholesaler." /></div>
                    <div class="col-md-6"><x-form.input name="supplierForm.contact_person" label="Contact person" maxlength="120" /></div>
                    <div class="col-md-6"><x-form.input name="supplierForm.phone" label="Phone" type="tel" maxlength="30" /></div>
                    <div class="col-md-6"><x-form.input name="supplierForm.email" label="Email" type="email" maxlength="255" /></div>
                    <div class="col-md-6"><x-form.input name="supplierForm.city" label="City" maxlength="80" /></div>
                    <div class="col-md-8"><x-form.input name="supplierForm.address" label="Address" maxlength="255" /></div>
                    <div class="col-md-4"><x-form.input name="supplierForm.ntn" label="NTN" maxlength="30" /></div>
                    <div class="col-md-6">
                        <x-form.input name="supplierForm.opening_balance" label="Opening balance" prefix="Rs." inputmode="decimal" placeholder="0"
                                      :hint="$editingSupplierId ? 'Changing it adds a correction to their account.' : 'What you already owed them. Negative if you paid in advance.'" />
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="f-supplier-notes">Notes</label>
                        <textarea id="f-supplier-notes" rows="2" wire:model="supplierForm.notes" maxlength="1000" placeholder="e.g. Gives 25% on textbooks, 30 days credit"
                                  @class(['form-control', 'is-invalid' => $errors->has('supplierForm.notes')])></textarea>
                        @error('supplierForm.notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="f-supplier-active" wire:model="supplierForm.is_active">
                            <label class="form-check-label" for="f-supplier-active">Active</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" wire:click="closeSupplierForm">Cancel</button>
                <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="saveSupplier">Save</button>
            </div>
        </form>
    </x-modal>
@endif
