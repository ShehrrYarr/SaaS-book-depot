<!DOCTYPE html>
{{--
    A printable document as a plain page (no app layout), so it prints edge
    to edge. ?autoprint=1 opens the print dialog on load (the till loads it
    in a hidden frame); ?embed=1 hides the toolbar.

    Expects $shop, $settings, $doc, $layout ('receipt' | 'a4'), $barcode,
    $switchUrl (the other layout, or null), $public (shown to a customer).
--}}
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $doc->title }} {{ $doc->number }} · {{ $shop->name }}</title>
    @include('printing.styles')
    <style>
        html, body { margin: 0; padding: 0; background: #e9ecef; font-family: "Segoe UI", Arial, sans-serif; }
        .toolbar { position: sticky; top: 0; z-index: 10; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; padding: 10px 16px; background: #fff; border-bottom: 1px solid #dee2e6; font-size: 14px; }
        .toolbar button, .toolbar a.btn { padding: 6px 14px; border: 0; border-radius: 6px; background: #0d6efd; color: #fff; font-size: 14px; cursor: pointer; text-decoration: none; }
        .toolbar a.link { color: #0d6efd; text-decoration: none; }
        .toolbar .muted { color: #6c757d; }
        .sheet { background: #fff; margin: 16px auto; box-shadow: 0 1px 4px rgba(0, 0, 0, .15); }
        .sheet.receipt { width: fit-content; padding: 4mm; }
        .sheet.a4 { width: 210mm; min-height: 297mm; padding: 12mm; }
        @page { {{ $layout === 'a4' ? 'size: A4; margin: 0;' : 'margin: 0;' }} }
        @media print {
            html, body { background: #fff; }
            .toolbar { display: none; }
            .sheet { margin: 0; box-shadow: none; }
            .sheet.receipt { padding: 0 {{ $settings['receipt_width'] === '58' ? '2mm' : '4mm' }}; }
        }
        @media screen and (max-width: 800px) {
            .sheet.a4 { width: auto; min-height: 0; padding: 6mm; margin: 0; }
            .sheet.a4 .bd-a4 { width: auto; min-height: 0; }
        }
    </style>
</head>
<body>
    @unless (request()->boolean('embed'))
        <div class="toolbar">
            <button type="button" onclick="window.print()">Print</button>
            @if ($switchUrl)
                <a class="link" href="{{ $switchUrl }}">{{ $layout === 'a4' ? 'Thermal receipt' : 'A4 invoice' }}</a>
            @endif
            @unless ($public)
                <span class="muted">{{ $layout === 'a4' ? 'A4, margins “None”.' : 'Choose the receipt printer; margins “None”.' }}</span>
            @endunless
        </div>
    @endunless

    <div class="sheet {{ $layout }}">
        @include('printing.'.$layout, ['shop' => $shop, 'settings' => $settings, 'doc' => $doc, 'barcode' => $barcode])
    </div>

    @if (request()->boolean('autoprint'))
        <script>
            window.addEventListener('load', () => setTimeout(() => window.print(), 150));
        </script>
    @endif
</body>
</html>
