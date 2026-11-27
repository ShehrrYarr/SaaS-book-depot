{{--
    A4 document: invoice, credit note, quotation or sales order. Expects
    $shop, $settings (PrintSettings) and $doc (PrintableDocument).
--}}
@php
    $m = fn ($amount) => money($amount, false);
    $showDiscount = $doc->hasDiscounts;
    $showTax = $doc->hasTax;
@endphp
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
            @if (filled($settings['header_text']))
                <div class="a-urdu" dir="auto">{!! nl2br(e($settings['header_text'])) !!}</div>
            @endif
        </div>
        <div class="a-doc">
            <div class="a-doc-title">{{ $doc->title }}</div>
            <div style="font-size: 12pt; font-weight: 700">{{ $doc->number }}</div>
            <div>Date: {{ $doc->date->format('d/m/Y') }}</div>
            @foreach ($doc->meta as [$label, $value])
                <div>{{ $label }}: {{ $value }}</div>
            @endforeach
        </div>
    </div>

    @if ($doc->voided) <div class="void-stamp">VOID — CANCELLED</div> @endif

    <div class="a-parties">
        <div>
            <div class="a-label">{{ in_array($doc->kind, ['quotation', 'sales_order'], true) ? 'For' : 'Bill to' }}</div>
            @if ($doc->customer)
                <div style="font-weight: 700; font-size: 11pt" dir="auto">{{ $doc->customer['name'] }}</div>
                @if ($doc->customer['address']) <div dir="auto">{{ $doc->customer['address'] }}</div> @endif
                @if ($doc->customer['phone']) <div>{{ $doc->customer['phone'] }}</div> @endif
            @else
                <div style="font-weight: 700">Cash sale</div>
            @endif
        </div>
        @if ($doc->staff)
            <div style="text-align: right">
                <div class="a-label">Prepared by</div>
                <div>{{ $doc->staff }}</div>
            </div>
        @endif
    </div>

    <table class="a-items">
        <thead>
            <tr>
                <th style="width: 7mm">#</th>
                <th>Item</th>
                <th class="text-end">Qty</th>
                <th class="text-end">Price</th>
                @if ($showDiscount) <th class="text-end">Discount</th> @endif
                @if ($showTax) <th class="text-end">GST</th> @endif
                <th class="text-end">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($doc->lines as $line)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td dir="auto">
                        {{ $line['name'] }}
                        @if ($line['note']) <div class="a-note">{{ $line['note'] }}</div> @endif
                    </td>
                    <td class="text-end nowrap">{{ $line['quantity'] }} {{ $line['unit'] }}</td>
                    <td class="text-end nowrap">{{ $m($line['price']) }}</td>
                    @if ($showDiscount) <td class="text-end nowrap">{{ \App\Support\Decimal::isPositive($line['discount']) ? $m($line['discount']) : '' }}</td> @endif
                    @if ($showTax) <td class="text-end nowrap">{{ \App\Support\Decimal::isPositive($line['tax_rate']) ? \App\Support\Decimal::trim($line['tax_rate']).'%' : '' }}</td> @endif
                    <td class="text-end nowrap">{{ $m($line['amount']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($doc->returned)
        <div class="a-section-title">Returned in exchange</div>
        <table class="a-items">
            <tbody>
                @foreach ($doc->returned as $line)
                    <tr>
                        <td style="width: 7mm">{{ $loop->iteration }}</td>
                        <td dir="auto">{{ $line['name'] }}</td>
                        <td class="text-end nowrap">{{ $line['quantity'] }} {{ $line['unit'] }}</td>
                        <td class="text-end nowrap">{{ $m($line['price']) }}</td>
                        <td class="text-end nowrap">−{{ $m($line['amount']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="a-summary">
        <div style="flex: 1">
            @if ($doc->payments)
                <div class="a-label">{{ $doc->kind === 'sale_return' ? 'Settled by' : 'Payment' }}</div>
                <table style="width: auto">
                    @foreach ($doc->payments as [$label, $amount])
                        <tr><td style="padding-right: 6mm">{{ $label }}</td><td class="text-end nowrap">{{ money($amount) }}</td></tr>
                    @endforeach
                </table>
            @endif
            @if ($settings['show_balance'] && $doc->balance)
                <div class="a-label" style="margin-top: 3mm">Your account</div>
                <table style="width: auto">
                    <tr><td style="padding-right: 6mm">Previous balance</td><td class="text-end nowrap">{{ money($doc->balance['before']) }}</td></tr>
                    <tr><td style="padding-right: 6mm"><strong>Balance now</strong></td><td class="text-end nowrap"><strong>{{ money($doc->balance['after']) }}</strong></td></tr>
                </table>
            @endif
            @if ($doc->note)
                <div class="a-label" style="margin-top: 3mm">Note</div>
                <div dir="auto">{!! nl2br(e($doc->note)) !!}</div>
            @endif
        </div>
        <table class="a-totals">
            @foreach ($doc->totals as $row)
                <tr @class(['a-strong' => $row[2] ?? false])><td>{{ $row[0] }}</td><td class="text-end nowrap">{{ ($row[2] ?? false) ? money($row[1]) : $m($row[1]) }}</td></tr>
            @endforeach
        </table>
    </div>

    <div class="a-footer">
        <div class="a-urdu" dir="auto" style="flex: 1">{!! nl2br(e($settings['invoice_footer'])) !!}</div>
        <div class="a-sign">{{ $doc->kind === 'quotation' ? 'Authorised signature' : 'Received by' }}</div>
    </div>
    <div class="a-powered">Powered by {{ config('app.name') }}</div>
</div>
