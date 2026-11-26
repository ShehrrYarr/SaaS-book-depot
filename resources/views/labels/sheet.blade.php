<!DOCTYPE html>
{{-- Printable barcode labels. A plain page (no app layout) so it prints edge to edge. --}}
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Labels · {{ $shop->name }}</title>
    @php
        $mm = fn ($value) => rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.').'mm';
        $compact = $layout['height'] < 30;
    @endphp
    <style>
        @page { size: {{ $layout['roll'] ? $mm($layout['width']).' '.$mm($layout['height']) : 'A4' }}; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; font-family: Arial, "Noto Nastaliq Urdu", sans-serif; color: #000; background: #e9ecef; }
        .toolbar { position: sticky; top: 0; z-index: 10; display: flex; flex-wrap: wrap; gap: 12px; align-items: center; padding: 10px 16px; background: #fff; border-bottom: 1px solid #dee2e6; font-size: 14px; }
        .toolbar button { padding: 6px 14px; border: 0; border-radius: 6px; background: #0d6efd; color: #fff; font-size: 14px; cursor: pointer; }
        .toolbar .muted { color: #6c757d; }
        .page {
            width: {{ $layout['roll'] ? $mm($layout['width']) : '210mm' }};
            height: {{ $layout['roll'] ? $mm($layout['height']) : '297mm' }};
            padding: {{ $mm($layout['top']) }} 0 0 {{ $mm($layout['left']) }};
            margin: 16px auto; background: #fff; box-shadow: 0 1px 4px rgba(0, 0, 0, .15); overflow: hidden;
            display: grid; align-content: start;
            grid-template-columns: repeat({{ $layout['cols'] }}, {{ $mm($layout['width']) }});
            grid-auto-rows: {{ $mm($layout['height']) }};
            column-gap: {{ $mm($layout['gap_x']) }}; row-gap: {{ $mm($layout['gap_y']) }};
            page-break-after: always; break-after: page;
        }
        .label {
            overflow: hidden; display: flex; flex-direction: column; justify-content: center; text-align: center;
            padding: {{ $compact ? '1mm 1.5mm' : '2mm 3mm' }};
        }
        .shop { font-size: {{ $compact ? '6pt' : '7pt' }}; text-transform: uppercase; letter-spacing: .03em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .name { font-size: {{ $compact ? '7pt' : '8.5pt' }}; font-weight: bold; line-height: 1.15; max-height: 2.3em; overflow: hidden; }
        .meta { font-size: {{ $compact ? '6pt' : '7pt' }}; line-height: 1.2; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .barcode { height: {{ $compact ? '7mm' : '10mm' }}; margin: .6mm auto 0; width: 92%; }
        .code { font-family: "Courier New", monospace; font-size: {{ $compact ? '6pt' : '7pt' }}; letter-spacing: .08em; }
        .price { font-size: {{ $compact ? '9pt' : '11pt' }}; font-weight: bold; }
        @media print {
            html, body { background: #fff; }
            .toolbar { display: none; }
            .page { margin: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Print {{ count($labels) }} {{ Str::plural('label', count($labels)) }}</button>
        <span>{{ $layout['name'] }}</span>
        <span class="muted">In the print dialog set margins to “None” and scale to 100%.</span>
        @if ($truncated) <span style="color:#dc3545">Only the first {{ \App\Http\Controllers\Shop\LabelSheetController::MAX_LABELS }} labels are shown.</span> @endif
    </div>

    @forelse ($pages as $page)
        @if ($layout['roll'])
            @foreach ($page as $unit)
                <div class="page">@include('labels.partials.label', ['unit' => $unit])</div>
            @endforeach
        @else
            <div class="page">
                @foreach ($page as $unit)
                    @include('labels.partials.label', ['unit' => $unit])
                @endforeach
            </div>
        @endif
    @empty
        <p style="text-align:center; padding: 48px; font-size: 15px">No labels to print. Close this tab and add items on the Print labels page.</p>
    @endforelse
</body>
</html>
