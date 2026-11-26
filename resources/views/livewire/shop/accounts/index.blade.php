<div>
    <x-page-header title="Accounts" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Accounts' => null]">
        <x-slot:actions>
            @if ($canManage)
                <a href="{{ route('shop.transfers.index') }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-arrow-left-right-line me-1"></i>Transfers</a>
                <button type="button" class="btn btn-sm btn-primary" wire:click="openForm"><i class="ri-add-line me-1"></i>Add bank account</button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4 mb-1">
        <div class="col-sm-6 col-xl-3"><x-stat-card label="Cash" :value="money($cashTotal)" icon="ri-money-dollar-box-line" color="success" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card label="In the bank" :value="money($bankTotal)" icon="ri-bank-line" color="primary" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card label="Total" :value="money(\App\Support\Decimal::add($cashTotal, $bankTotal))" icon="ri-wallet-3-line" color="info" /></div>
    </div>

    <div class="row g-4">
        @foreach ($accounts as $account)
            <div class="col-md-6 col-xxl-4" wire:key="account-{{ $account->id }}">
                <div @class(['card card-h-100', 'opacity-75' => ! $account->is_active])>
                    <div class="card-body">
                        <div class="hstack gap-3 mb-3">
                            <span class="avatar avatar-item rounded-2 {{ $account->isCash() ? 'bg-success-subtle text-success' : 'bg-primary-subtle text-primary' }}">
                                <i class="{{ $account->type->icon() }} fs-18"></i>
                            </span>
                            <div class="flex-grow-1 min-w-0">
                                <a href="{{ route('shop.accounts.show', $account) }}" wire:navigate class="fw-semibold text-body d-block text-truncate">{{ $account->name }}</a>
                                <div class="fs-12 text-muted text-truncate">{{ $account->isCash() ? 'Cash at the shop' : ($account->details() ?: 'Bank account') }}</div>
                            </div>
                            @if ($canManage)
                                <div class="dropdown">
                                    <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account actions"><i class="ri-more-2-fill"></i></button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><button type="button" class="dropdown-item" wire:click="openForm({{ $account->id }})"><i class="ri-pencil-line me-2"></i>Edit</button></li>
                                        @if (! $account->is_system && ! $account->transactions_count)
                                            <li>
                                                <button type="button" class="dropdown-item text-danger"
                                                        x-on:click="BookDepot.confirm({ title: @js("Delete {$account->name}?"), confirmText: 'Delete' }).then(ok => ok && $wire.delete({{ $account->id }}))">
                                                    <i class="ri-delete-bin-line me-2"></i>Delete
                                                </button>
                                            </li>
                                        @endif
                                    </ul>
                                </div>
                            @endif
                        </div>
                        <div @class(['fs-3 fw-semibold', 'text-danger' => \App\Support\Decimal::isNegative($account->balance)])>{{ money($account->balance) }}</div>
                        <div class="hstack flex-wrap gap-2 mt-2">
                            @if ($account->is_system) <span class="badge bg-light text-body">Default</span> @endif
                            @if ($account->card_machine) <span class="badge bg-info-subtle text-info"><i class="ri-bank-card-line me-1"></i>{{ $account->card_machine }}</span> @endif
                            @if (! $account->is_active) <span class="badge bg-secondary-subtle text-secondary">Switched off</span> @endif
                            @if (\App\Support\Decimal::isNegative($account->balance))
                                <span class="badge bg-danger-subtle text-danger">Below zero: check for missing entries</span>
                            @endif
                        </div>
                    </div>
                    <div class="card-footer bg-transparent fs-13">
                        <a href="{{ route('shop.accounts.show', $account) }}" wire:navigate>View transactions <i class="ri-arrow-right-s-line"></i></a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <p class="text-muted fs-12 mt-3">Card payments taken at the till go into the bank account that has the card machine.</p>

    @if ($showForm)
        @php($system = (bool) $editing?->is_system)
        <x-modal :title="$editingId ? 'Edit '.($editing->name ?? 'account') : 'Add bank account'" close="closeForm" size="modal-lg">
            <form wire:submit="save" novalidate>
                <div class="modal-body">
                    <div class="row g-4">
                        @unless ($system)
                            <div class="col-md-6"><x-form.input name="form.name" label="Name in BookDepot" required maxlength="80" placeholder="e.g. Meezan Bank" /></div>
                            <div class="col-md-6"><x-form.input name="form.bank_name" label="Bank" maxlength="80" /></div>
                            <div class="col-md-6"><x-form.input name="form.account_title" label="Account title" maxlength="120" /></div>
                            <div class="col-md-6"><x-form.input name="form.account_number" label="Account number / IBAN" maxlength="40" /></div>
                            <div class="col-md-6">
                                <x-form.input name="form.card_machine" label="Card machine" maxlength="60" placeholder="e.g. Meezan POS"
                                              hint="If a card machine pays into this account, name it: the till then offers card payments." />
                            </div>
                        @endunless
                        <div class="col-md-6">
                            <x-form.input name="form.opening_balance" label="Opening balance" prefix="Rs." inputmode="decimal" placeholder="0"
                                          :hint="$editingId ? 'Changing it adds a correction to the account.' : 'What was in it when you started using BookDepot.'" />
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="f-account-notes">Notes</label>
                            <textarea id="f-account-notes" rows="2" wire:model="form.notes" maxlength="1000" @class(['form-control', 'is-invalid' => $errors->has('form.notes')])></textarea>
                            @error('form.notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        @unless ($system)
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input @class(['form-check-input', 'is-invalid' => $errors->has('form.is_active')]) type="checkbox" role="switch" id="f-account-active" wire:model="form.is_active">
                                    <label class="form-check-label" for="f-account-active">In use</label>
                                    @error('form.is_active') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        @endunless
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" wire:click="closeForm">Cancel</button>
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">Save</button>
                </div>
            </form>
        </x-modal>
    @endif
</div>
