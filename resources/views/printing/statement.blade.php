<!DOCTYPE html>
{{--
    Statement of account (A4) for a customer, school or supplier. Expects
    $shop, $settings, $party, $supplier (bool), $from (?date), $to, $rows
    (ledger entries with running_balance), $opening, $charged, $credited, $closing.
--}}
@php
    $m = fn ($amount) => money($amount, false);
    $upLabel = $supplier ? 'Billed' : 'Charged';
    $downLabel = $supplier ? 'Paid / returned' : 'Paid / returned';
@endphp
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Statement · {{ $party->name }} · {{ $shop->name }}</title>
    @include('printing.styles')
    <style>
        html, body { margin: 0; padding: 0; background: #e9ecef; font-family: "Segoe UI", Arial, sans-serif; }
        .toolbar { position: sticky; top: 0; z-index: 10; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; padding: 10px 16px; background: #fff; border-bottom: 1px solid #dee2e6; font-size: 14px; }
        .toolbar button { padding: 6px 14px; border: 0; border-radius: 6px; background: #0d6efd; color: #fff; font-size: 14px; cursor: pointer; }
        .toolbar .muted { color: #6c757d; }
        .sheet { background: #fff; margin: 16px auto; box-shadow: 0 1px 4px rgba(0, 0, 0, .15); width: 210mm; min-height: 297mm; padding: 12mm; box-sizing: border-box; }
        .bd-a4 .s-boxes { display: grid; grid-template-columns: repeat(4, 1fr); gap: 3mm; margin: 4mm 0 5mm; }
        .bd-a4 .s-box { border: 1px solid #ccc; padding: 2mm 3mm; }
        .bd-a4 .s-box strong { display: block; font-size: 11pt; }
        .bd-a4 .s-muted { color: #666; }
        @page { size: A4; margin: 0; }
        @media print {
            html, body { background: #fff; }
            .toolbar { display: none; }
            .sheet { margin: 0; box-shadow: none; }
        }
        @media screen and (max-width: 800px) {
            .sheet { width: auto; min-height: 0; padding: 6mm; margin: 0; }
            .sheet .bd-a4 { width: auto; min-height: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Print</button>
        <span class="muted">A4, margins “None”. Change the dates on the {{ $supplier ? 'supplier’s' : 'account' }} page, then print again.</span>
    </div>

    <div class="sheet">
        <div class="bd-print bd-a4">
            <div class="a-head">
                @if ($settings['invoice_logo'] && $shop->logoUrl())
                    <img src="{{ $shop->logoUrl() }}" alt="" class="a-logo">
                @endif
                <div class="a-shop">
                    <div class="a-shop-name" dir="auto">{{ $shop->name }}</div>
                    @if ($shop->address || $shop->city)
                        <div dir="auto">{{ collect([$shop->address, $shop->city])->filter()->implode(', ') }}</div>
                    @endif
                    <div>{{ collect([$shop->phone ? 'Ph: '.$shop->phone : null, $shop->email])->filter()->implode(' · ') }}</div>
                    @if ($settings['show_tax_numbers'] && ($shop->ntn || $shop->strn))
                        <div>{{ collect([$shop->ntn ? 'NTN: '.$shop->ntn : null, $shop->strn ? 'STRN: '.$shop->strn : null])->filter()->implode(' · ') }}</div>
                    @endif
                </div>
                <div class="a-doc">
                    <div class="a-doc-title">Statement</div>
                    <div>{{ $from ? $from->format('d/m/Y').' – '.$to->format('d/m/Y') : 'Up to '.$to->format('d/m/Y') }}</div>
                    <div class="s-muted">Printed {{ now()->format('d/m/Y g:i a') }}</div>
                </div>
            </div>

            <div class="a-parties">
                <div>
                    <div class="a-label">{{ $supplier ? 'Supplier' : ($party->isSchool() ? 'School' : 'Customer') }}</div>
                    <div style="font-weight: 700; font-size: 11pt" dir="auto">{{ $party->name }}</div>
                    @if ($party->contact_person) <div dir="auto">{{ $party->contact_person }}</div> @endif
                    @if ($party->address || $party->city) <div dir="auto">{{ collect([$party->address, $party->city])->filter()->implode(', ') }}</div> @endif
                    @if ($party->phone) <div>{{ $party->phone }}</div> @endif
                </div>
                @if (! $supplier && $party->credit_limit !== null)
                    <div style="text-align: right">
                        <div class="a-label">Credit limit</div>
                        <div>Rs. {{ $m($party->credit_limit) }}</div>
                    </div>
                @endif
            </div>

            <div class="s-boxes">
                <div class="s-box"><span class="a-label">{{ $from ? 'Balance before' : 'Opening' }}</span><strong>Rs. {{ $m($opening) }}</strong></div>
                <div class="s-box"><span class="a-label">{{ $upLabel }}</span><strong>Rs. {{ $m($charged) }}</strong></div>
                <div class="s-box"><span class="a-label">{{ $downLabel }}</span><strong>Rs. {{ $m($credited) }}</strong></div>
                <div class="s-box"><span class="a-label">Balance at {{ $to->format('d/m/Y') }}</span><strong>Rs. {{ $m($closing) }}</strong></div>
            </div>

            <table class="a-items">
                <thead>
                    <tr>
                        <th style="width: 22mm">Date</th>
                        <th>Details</th>
                        <th class="text-end" style="width: 28mm">{{ $upLabel }}</th>
                        <th class="text-end" style="width: 28mm">{{ $downLabel }}</th>
                        <th class="text-end" style="width: 30mm">Balance</th>
                    </tr>
                </thead>
                <tbody>
                    @if ($from)
                        <tr>
                            <td>{{ $from->format('d/m/Y') }}</td>
                            <td class="s-muted">Balance brought forward</td>
                            <td></td>
                            <td></td>
                            <td class="text-end">{{ $m($opening) }}</td>
                        </tr>
                    @endif
                    @forelse ($rows as $entry)
                        @php($up = Decimal::isPositive($entry->amount))
                        <tr>
                            <td>{{ $entry->entry_date->format('d/m/Y') }}</td>
                            <td>
                                {{ $entry->type->label($supplier) }}@if ($entry->reference && isset($entry->reference->number)) {{ $entry->reference->number }}@endif
                                @if ($entry->is_reversal) <span class="s-muted">(cancelled)</span> @endif
                                @if ($entry->description) <div class="s-muted" style="font-size: 8.5pt" dir="auto">{{ $entry->description }}</div> @endif
                            </td>
                            <td class="text-end">{{ $up ? $m($entry->amount) : '' }}</td>
                            <td class="text-end">{{ $up ? '' : $m(Decimal::abs($entry->amount)) }}</td>
                            <td class="text-end">{{ $m($entry->running_balance) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="s-muted" style="text-align: center; padding: 6mm">Nothing on the account in these dates.</td></tr>
                    @endforelse
                </tbody>
            </table>

            <div class="a-summary">
                <div class="s-muted" style="font-size: 9pt; max-width: 100mm">
                    @if ($supplier)
                        A positive balance is what {{ $shop->name }} owes {{ $party->name }}.
                    @elseif (Decimal::isPositive($closing))
                        Please pay the balance of Rs. {{ $m($closing) }}. Thank you.
                    @elseif (Decimal::isNegative($closing))
                        Rs. {{ $m(Decimal::abs($closing)) }} is held for you as an advance.
                    @else
                        Your account is settled. Thank you.
                    @endif
                </div>
                <table class="a-totals">
                    <tr><td>{{ $supplier ? 'Owed to supplier' : 'Balance due' }}</td><td class="text-end"><strong>Rs. {{ $m($closing) }}</strong></td></tr>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
