{{--
    A customer's or supplier's account (App\Livewire\Concerns\WithLedger rows).
    @include('livewire.shop.partials.party-ledger', ['ledger' => $ledger, 'supplier' => false, 'statementUrl' => …])
--}}
@php
    $rows = $ledger['rows'];
    $upLabel = $supplier ? 'Billed' : 'Charged';
@endphp

<div class="card">
    <div class="card-header hstack flex-wrap gap-3">
        <h5 class="card-title mb-0 flex-grow-1">Account</h5>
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
        @isset($statementUrl)
            <a href="{{ $statementUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-light"><i class="ri-printer-line me-1"></i>Print statement</a>
        @endisset
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr class="fs-13">
                        <th scope="col" class="ps-4">Date</th>
                        <th scope="col">Details</th>
                        <th scope="col" class="text-end">{{ $upLabel }}</th>
                        <th scope="col" class="text-end">Paid / returned</th>
                        <th scope="col" class="text-end pe-4">Balance</th>
                    </tr>
                </thead>
                <tbody wire:loading.class="opacity-50">
                    @if ($ledger['filtered'] && $rows->onLastPage())
                        <tr class="fs-13 text-muted"><td class="ps-4" colspan="4">Balance before {{ $from }}</td><td class="text-end pe-4">{{ money($ledger['opening']) }}</td></tr>
                    @endif
                    @forelse ($rows as $entry)
                        @php
                            $link = \App\Support\DocumentLinks::url($entry->reference);
                            $up = \App\Support\Decimal::isPositive($entry->amount);
                        @endphp
                        <tr wire:key="entry-{{ $entry->id }}" @class(['fs-13', 'text-muted' => $entry->is_reversal])>
                            <td class="ps-4 text-nowrap">{{ $entry->entry_date->format('j M Y') }}</td>
                            <td>
                                <span class="badge {{ $entry->type->badgeClass() }}">{{ $entry->type->label($supplier) }}</span>
                                @if ($entry->reference && isset($entry->reference->number))
                                    @if ($link)
                                        <a href="{{ $link }}" wire:navigate class="ms-1">{{ $entry->reference->number }}</a>
                                    @else
                                        <span class="ms-1">{{ $entry->reference->number }}</span>
                                    @endif
                                @endif
                                @if ($entry->is_reversal) <span class="badge bg-danger-subtle text-danger ms-1">Reversal</span> @endif
                                @if ($entry->description) <div class="text-muted fs-12">{{ $entry->description }}</div> @endif
                            </td>
                            <td class="text-end text-nowrap">{{ $up ? money($entry->amount) : '' }}</td>
                            <td class="text-end text-nowrap">{{ $up ? '' : money(ltrim($entry->amount, '-')) }}</td>
                            <td class="text-end text-nowrap pe-4 fw-semibold">{{ money($entry->running_balance) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-5">{{ $ledger['filtered'] ? 'Nothing in these dates.' : 'Nothing on this account yet.' }}</td></tr>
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
