<div>
    @php
        $rows = $ledger['rows'];
    @endphp

    <x-page-header :title="$account->name" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Accounts' => route('shop.accounts.index'), $account->name => null]">
        <x-slot:actions>
            @if ($canManage && $account->is_active)
                <a href="{{ route('shop.expenses.index', ['add' => 1, 'account' => $account->id]) }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-receipt-line me-1"></i>Add expense</a>
                <a href="{{ route('shop.transfers.index', ['add' => 1, 'from' => $account->id]) }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-arrow-left-right-line me-1"></i>Transfer</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4 mb-1">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Balance" :value="money($account->balance)" :icon="$account->type->icon()" :color="\App\Support\Decimal::isNegative($account->balance) ? 'danger' : 'success'"
                         :hint="$account->isCash() ? 'Cash at the shop' : ($account->details() ?: 'Bank account')" />
        </div>
        @if ($account->card_machine)
            <div class="col-sm-6 col-xl-3">
                <x-stat-card label="Card machine" :value="$account->card_machine" icon="ri-bank-card-line" color="info" hint="Card payments at the till land here" />
            </div>
        @endif
    </div>

    <div class="card">
        <div class="card-header hstack flex-wrap gap-3">
            <h5 class="card-title mb-0 flex-grow-1">Transactions</h5>
            <div wire:ignore x-data="datePicker()" style="width: 9.5rem">
                <input type="text" class="form-control form-control-sm" placeholder="From dd/mm/yyyy" aria-label="From date" autocomplete="off" data-date-filter wire:model.live="from">
            </div>
            <div wire:ignore x-data="datePicker()" style="width: 9.5rem">
                <input type="text" class="form-control form-control-sm" placeholder="To dd/mm/yyyy" aria-label="To date" autocomplete="off" data-date-filter wire:model.live="to">
            </div>
            @if ($ledger['filtered'])
                <button type="button" class="btn btn-link btn-sm text-decoration-none" wire:click="clearDates"
                        x-on:click="$el.closest('.card-header').querySelectorAll('[data-date-filter]').forEach(input => input.value = '')">All dates</button>
            @endif
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="fs-13">
                            <th scope="col" class="ps-4">Date</th>
                            <th scope="col">Details</th>
                            <th scope="col" class="text-end">In</th>
                            <th scope="col" class="text-end">Out</th>
                            <th scope="col" class="text-end pe-4">Balance</th>
                        </tr>
                    </thead>
                    <tbody wire:loading.class="opacity-50">
                        @if ($ledger['filtered'] && $rows->onLastPage())
                            <tr class="fs-13 text-muted"><td class="ps-4" colspan="4">Balance before {{ $from }}</td><td class="text-end pe-4">{{ money($ledger['opening']) }}</td></tr>
                        @endif
                        @forelse ($rows as $transaction)
                            @php
                                $link = \App\Support\DocumentLinks::url($transaction->reference);
                                $in = $transaction->isIncoming();
                            @endphp
                            <tr wire:key="transaction-{{ $transaction->id }}" @class(['fs-13', 'text-muted' => $transaction->is_reversal])>
                                <td class="ps-4 text-nowrap">{{ $transaction->entry_date->format('j M Y') }}</td>
                                <td>
                                    <span class="badge {{ $transaction->type->badgeClass() }}">{{ $transaction->type->label() }}</span>
                                    @if ($transaction->reference && isset($transaction->reference->number))
                                        @if ($link)
                                            <a href="{{ $link }}" wire:navigate class="ms-1">{{ $transaction->reference->number }}</a>
                                        @else
                                            <span class="ms-1">{{ $transaction->reference->number }}</span>
                                        @endif
                                    @endif
                                    @if ($transaction->is_reversal) <span class="badge bg-danger-subtle text-danger ms-1">Reversal</span> @endif
                                    @if ($transaction->description) <div class="text-muted fs-12">{{ $transaction->description }}</div> @endif
                                </td>
                                <td class="text-end text-nowrap text-success">{{ $in ? money($transaction->amount) : '' }}</td>
                                <td class="text-end text-nowrap text-danger">{{ $in ? '' : money(ltrim($transaction->amount, '-')) }}</td>
                                <td class="text-end text-nowrap pe-4 fw-semibold">{{ money($transaction->running_balance) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-5">{{ $ledger['filtered'] ? 'Nothing in these dates.' : 'No transactions yet.' }}</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="fw-semibold fs-13">
                            <td colspan="4" class="ps-4 text-end">{{ $ledger['filtered'] && $to !== '' ? 'Balance at '.$to : 'Balance now' }}</td>
                            <td class="text-end pe-4">{{ money($ledger['closing']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        @if ($rows->hasPages())
            <div class="card-footer">{{ $rows->links() }}</div>
        @endif
    </div>
</div>
