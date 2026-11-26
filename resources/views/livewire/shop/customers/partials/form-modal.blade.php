{{-- Add/edit customer or school (App\Livewire\Shop\Customers\Concerns\EditsCustomer). --}}
@if ($showCustomerForm)
    @php
        $isSchool = ($customerForm['type'] ?? '') === 'school';
        $noun = $isSchool ? 'school' : 'customer';
    @endphp
    <x-modal :title="$editingCustomerId ? 'Edit '.$noun : 'Add '.$noun" close="closeCustomerForm" size="modal-lg">
        <form wire:submit="saveCustomer" novalidate>
            <div class="modal-body">
                <div class="row g-4">
                    <div class="col-12">
                        <div class="btn-group" role="group" aria-label="Customer or school">
                            <input type="radio" class="btn-check" id="type-individual" value="individual" wire:model.live="customerForm.type">
                            <label class="btn btn-sm btn-outline-primary" for="type-individual"><i class="ri-user-3-line me-1"></i>Customer</label>
                            <input type="radio" class="btn-check" id="type-school" value="school" wire:model.live="customerForm.type">
                            <label class="btn btn-sm btn-outline-primary" for="type-school"><i class="ri-community-line me-1"></i>School</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <x-form.input name="customerForm.name" :label="$isSchool ? 'School name' : 'Name'" required maxlength="160"
                                      :hint="$isSchool ? 'Include the branch if it has several, e.g. “Green Valley School, Model Town”.' : null" />
                    </div>
                    <div class="col-md-6"><x-form.input name="customerForm.contact_person" label="Contact person" maxlength="120" /></div>
                    <div class="col-md-6"><x-form.input name="customerForm.phone" label="Phone" type="tel" maxlength="30" placeholder="03xx xxxxxxx" /></div>
                    <div class="col-md-6"><x-form.input name="customerForm.email" label="Email" type="email" maxlength="255" /></div>
                    <div class="col-md-6"><x-form.input name="customerForm.city" label="City" maxlength="80" /></div>
                    <div class="col-12"><x-form.input name="customerForm.address" label="Address" maxlength="255" /></div>

                    <div class="col-12"><hr class="my-0"></div>

                    <div class="col-md-4">
                        <label class="form-label" for="f-price-level">Price level</label>
                        <select id="f-price-level" wire:model="customerForm.price_level" @class(['form-select', 'is-invalid' => $errors->has('customerForm.price_level')])>
                            @foreach (\App\Enums\PriceLevel::cases() as $level)
                                <option value="{{ $level->value }}">{{ $level->label() }}</option>
                            @endforeach
                        </select>
                        @error('customerForm.price_level') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">The till charges these prices (Retail where an item has none).</div>
                    </div>
                    <div class="col-md-4">
                        <x-form.input name="customerForm.credit_limit" label="Credit limit" prefix="Rs." inputmode="decimal" placeholder="No limit"
                                      hint="How much they may owe. Blank for no limit." />
                    </div>
                    <div class="col-md-4">
                        <x-form.input name="customerForm.opening_balance" label="Opening balance" prefix="Rs." inputmode="decimal" placeholder="0"
                                      :hint="$editingCustomerId ? 'Changing it adds a correction to their account.' : 'What they already owed you. Negative if they paid in advance.'" />
                    </div>

                    <div class="col-12">
                        <label class="form-label" for="f-customer-notes">Notes</label>
                        <textarea id="f-customer-notes" rows="2" wire:model="customerForm.notes" maxlength="1000" @class(['form-control', 'is-invalid' => $errors->has('customerForm.notes')])></textarea>
                        @error('customerForm.notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="f-customer-active" wire:model="customerForm.is_active">
                            <label class="form-check-label" for="f-customer-active">Active</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" wire:click="closeCustomerForm">Cancel</button>
                <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="saveCustomer">Save</button>
            </div>
        </form>
    </x-modal>
@endif
