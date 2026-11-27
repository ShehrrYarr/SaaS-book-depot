{{--
    Thermal receipt (80 or 58 mm). Expects $shop, $settings (PrintSettings),
    $doc (App\Support\Printing\PrintableDocument), $barcode (SVG or null).
--}}
@php($m = fn ($amount) => money($amount, false))
<div @class(['bd-print bd-receipt', 'bd-w58' => $settings['receipt_width'] === '58'])>
    <div class="r-head">
        @if ($settings['receipt_logo'] && $shop->logoUrl())
            <img src="{{ $shop->logoUrl() }}" alt="" class="r-logo">
        @endif
        <div class="r-shop" dir="auto">{{ $shop->name }}</div>
        @if ($shop->address || $shop->city)
            <div class="r-small" dir="auto">{{ collect([$shop->address, $shop->city])->filter()->implode(', ') }}</div>
        @endif
        @if ($shop->phone) <div class="r-small">Ph: {{ $shop->phone }}</div> @endif
        @if (filled($settings['header_text']))
            <div class="r-small r-urdu" dir="auto">{!! nl2br(e($settings['header_text'])) !!}</div>
        @endif
        @if ($settings['show_tax_numbers'] && ($shop->ntn || $shop->strn))
            <div class="r-small">{{ collect([$shop->ntn ? 'NTN '.$shop->ntn : null, $shop->strn ? 'STRN '.$shop->strn : null])->filter()->implode(' · ') }}</div>
        @endif
    </div>

    <div class="r-rule"></div>
    <div class="r-title"><span>{{ $doc->receiptTitle }}</span><span>{{ $doc->number }}</span></div>
    <div class="r-small">
        {{ $doc->date->format('d/m/Y') }}@if ($doc->time) {{ $doc->time->format('g:i a') }}@endif
        @if ($doc->staff) · {{ $doc->staff }} @endif
    </div>
    @foreach ($doc->meta as [$label, $value])
        <div class="r-small">{{ $label }}: {{ $value }}</div>
    @endforeach
    @if ($doc->customer)
        <div class="r-small" dir="auto"><strong>{{ $doc->customer['name'] }}</strong>@if ($doc->customer['phone']) · {{ $doc->customer['phone'] }}@endif</div>
    @endif
    @if ($doc->voided) <div class="void-stamp">VOID</div> @endif

    <div class="r-rule"></div>
    <table class="r-items">
        @foreach ($doc->lines as $line)
            <tr class="r-name"><td colspan="2" dir="auto">{{ $line['name'] }}</td></tr>
            <tr class="r-calc">
                <td>
                    {{ $line['quantity'] }}{{ $line['unit'] !== 'Piece' ? ' '.$line['unit'] : '' }} × {{ $m($line['price']) }}
                    @if (\App\Support\Decimal::isPositive($line['discount'])) <span class="muted">− {{ $m($line['discount']) }}</span> @endif
                    @if ($line['note']) <span class="muted">({{ $line['note'] }})</span> @endif
                </td>
                <td class="text-end nowrap">{{ $m($line['amount']) }}</td>
            </tr>
        @endforeach
    </table>

    @if ($doc->returned)
        <div class="r-section">Returned</div>
        <table class="r-items">
            @foreach ($doc->returned as $line)
                <tr class="r-name"><td colspan="2" dir="auto">{{ $line['name'] }}</td></tr>
                <tr class="r-calc"><td>{{ $line['quantity'] }}{{ $line['unit'] !== 'Piece' ? ' '.$line['unit'] : '' }} × {{ $m($line['price']) }}</td><td class="text-end nowrap">−{{ $m($line['amount']) }}</td></tr>
            @endforeach
        </table>
    @endif

    <div class="r-rule"></div>
    <table class="r-totals">
        @foreach ($doc->totals as $row)
            <tr @class(['r-strong' => $row[2] ?? false])><td>{{ $row[0] }}</td><td class="text-end nowrap">{{ ($row[2] ?? false) ? money($row[1]) : $m($row[1]) }}</td></tr>
        @endforeach
    </table>
    @if ($doc->payments)
        <table class="r-totals" style="margin-top: 1mm">
            @foreach ($doc->payments as [$label, $amount])
                <tr><td>{{ $label }}</td><td class="text-end nowrap">{{ $m($amount) }}</td></tr>
            @endforeach
        </table>
    @endif
    @if ($settings['show_balance'] && $doc->balance)
        <div class="r-rule"></div>
        <table class="r-totals">
            <tr><td>Previous balance</td><td class="text-end nowrap">{{ $m($doc->balance['before']) }}</td></tr>
            <tr><td><strong>Balance now</strong></td><td class="text-end nowrap"><strong>{{ $m($doc->balance['after']) }}</strong></td></tr>
        </table>
    @endif

    @if ($doc->note) <div class="r-small" style="margin-top: 1.5mm" dir="auto">Note: {{ $doc->note }}</div> @endif

    @if (filled($settings['receipt_footer']))
        <div class="r-rule"></div>
        <div class="r-foot r-urdu" dir="auto">{!! nl2br(e($settings['receipt_footer'])) !!}</div>
    @endif
    @if ($settings['show_barcode'] && $barcode)
        <div class="r-barcode">{!! $barcode !!}</div>
        <div class="r-small" style="text-align:center">{{ $doc->number }}</div>
    @endif
    <div class="r-powered">Powered by {{ config('app.name') }}</div>
</div>
