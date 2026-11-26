<div>
    <x-page-header title="Transfers" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Accounts' => route('shop.accounts.index'), 'Transfers' => null]">
        <x-slot:actions>
            @if ($canManage)
                <button type="button" class="btn btn-sm btn-primary" wire:click="openForm"><i class="ri-arrow-left-right-line me-1"></i>New transfer</button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="card-header">
            <div class="form-icon" style="max-width: 22rem">
                <input type="search" class="form-control form-control-icon" placeholder="Search number or note" aria-label="Search transfers" wire:model.live.debounce.300ms="search">
                <i class="ri-search-2-line text-muted"></i>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="fs-13">
                            <th scope="col" class="ps-4">Number</th>
                            <th scope="col">Date</th>
                            <th scope="col">From → to</th>
                            <th scope="col" class="text-end">Amount</th>
                            <th scope="col">By</th>
                            <th scope="col" class="pe-4"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody wire:loading.class="opacity-50">
                        @forelse ($transfers as $transfer)
                            <tr wire:key="transfer-{{ $transfer->id }}" @class(['fs-13', 'text-muted' => $transfer->isVoided()])>
                                <td class="ps-4">
                                    <span class="fw-semibold font-monospace">{{ $transfer->number }}</span>
                                    @if ($transfer->isVoided())
                                        <span class="badge bg-danger-subtle text-danger ms-1" x-tooltip="@js('Voided: '.$transfer->void_reason)">Void</span>
                                    @endif
                                    <div class="text-muted fs-12">{{ $transfer->kind() }}</div>
                                </td>
                                <td class="text-nowrap">{{ $transfer->transfer_date->format('j M Y') }}</td>
                                <td>
                                    <a href="{{ route('shop.accounts.show', $transfer->fromAccount) }}" wire:navigate class="text-body">{{ $transfer->fromAccount->name }}</a>
                                    <i class="ri-arrow-right-line text-muted mx-1"></i>
                                    <a href="{{ route('shop.accounts.show', $transfer->toAccount) }}" wire:navigate class="text-body">{{ $transfer->toAccount->name }}</a>
                                    @if ($transfer->note) <div class="text-muted fs-12">{{ $transfer->note }}</div> @endif
                                </td>
                                <td @class(['text-end text-nowrap fw-semibold', 'text-decoration-line-through' => $transfer->isVoided()])>{{ money($transfer->amount) }}</td>
                                <td class="text-muted">{{ $transfer->user?->name ?? 'System' }}</td>
                                <td class="pe-4 text-end">
                                    @if ($canManage && ! $transfer->isVoided())
                                        <button type="button" class="btn btn-sm btn-light text-danger" wire:click="confirmVoid({{ $transfer->id }})" x-tooltip="'Void'" aria-label="Void {{ $transfer->number }}"><i class="ri-close-circle-line"></i></button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-6">{{ $search !== '' ? 'No transfers match your search.' : 'No transfers yet. Record cash you deposit in the bank, or take out of it.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($transfers->hasPages())
            <div class="card-footer">{{ $transfers->links() }}</div>
        @endif
    </div>

    @if ($showForm)
        <x-modal title="New transfer" close="closeForm">
            <form wire:submit="save" novalidate>
                <div class="modal-body">
                    @if ($accounts->count() < 2)
                        <div class="alert alert-warning mb-0">Add a bank account first: a transfer moves money between two of your accounts.</div>
                    @else
                        <div class="row g-4">
                            <div class="col-md-6">
                                <label class="form-label" for="f-fromAccountId">From</label>
                                <select id="f-fromAccountId" wire:model="fromAccountId" @class(['form-select', 'is-invalid' => $errors->has('fromAccountId')])>
                                    @foreach ($accounts as $account)
                                        <option value="{{ $account->id }}">{{ $account->name }} ({{ money($account->balance) }})</option>
                                    @endforeach
                                </select>
                                @error('fromAccountId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="f-toAccountId">To</label>
                                <select id="f-toAccountId" wire:model="toAccountId" @class(['form-select', 'is-invalid' => $errors->has('toAccountId')])>
                                    @foreach ($accounts as $account)
                                        <option value="{{ $account->id }}">{{ $account->name }} ({{ money($account->balance) }})</option>
                                    @endforeach
                                </select>
                                @error('toAccountId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6"><x-form.input name="amount" label="Amount" prefix="Rs." inputmode="decimal" required /></div>
                            <div class="col-md-6"><x-form.date name="date" label="Date" required /></div>
                            <div class="col-12"><x-form.input name="note" label="Note" maxlength="500" placeholder="e.g. Deposit slip 4471" /></div>
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" wire:click="closeForm">Cancel</button>
                    <button type="submit" class="btn btn-primary" @disabled($accounts->count() < 2) wire:loading.attr="disabled" wire:target="save">Save transfer</button>
                </div>
            </form>
        </x-modal>
    @endif

    @if ($voiding)
        @include('livewire.shop.partials.void-modal', [
            'number' => $voiding->number,
            'effect' => 'The money goes back from '.$voiding->toAccount->name.' to '.$voiding->fromAccount->name.'.',
            'payments' => [],
        ])
    @endif
</div>
