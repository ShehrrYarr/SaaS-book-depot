{{--
    Styles for printed documents: the thermal receipt (.bd-receipt) and the
    A4 page (.bd-a4). Used by the print pages and the settings preview.

    Urdu: characters in the Arabic script use "BD Urdu" (Noto Nastaliq Urdu
    when it's installed on the computer, or bundled at
    public/assets/fonts/NotoNastaliqUrdu-Regular.ttf); everything else uses
    the normal font. Without either, the system's own Urdu font is used.
--}}
@php($bundledUrdu = file_exists(public_path('assets/fonts/NotoNastaliqUrdu-Regular.ttf')))
<style>
    @font-face {
        font-family: "BD Urdu";
        src: local("Noto Nastaliq Urdu"), local("NotoNastaliqUrdu-Regular")@if ($bundledUrdu), url("{{ asset('assets/fonts/NotoNastaliqUrdu-Regular.ttf') }}") format("truetype")@endif;
        unicode-range: U+0600-06FF, U+0750-077F, U+08A0-08FF, U+FB50-FDFF, U+FE70-FEFF;
        font-display: swap;
    }
    .bd-print { font-family: "BD Urdu", "Segoe UI", Arial, sans-serif; color: #000; background: #fff; font-variant-numeric: tabular-nums; }
    .bd-print * { box-sizing: border-box; }
    .bd-print table { width: 100%; border-collapse: collapse; }
    .bd-print .text-end { text-align: right; }
    .bd-print .nowrap { white-space: nowrap; }
    .bd-print .muted { color: #444; }
    .bd-print [dir="auto"] { unicode-bidi: plaintext; }
    .bd-print .void-stamp { border: 2px solid #000; text-align: center; font-weight: 700; letter-spacing: .2em; padding: 2px 0; margin: 6px 0; }

    /* Thermal receipt */
    .bd-receipt { width: 72mm; padding: 2mm 0; font-size: 12px; line-height: 1.35; }
    .bd-receipt.bd-w58 { width: 48mm; font-size: 10.5px; }
    .bd-receipt .r-head { text-align: center; }
    .bd-receipt .r-logo { max-width: 60%; max-height: 18mm; margin: 0 auto 2mm; display: block; filter: grayscale(1); }
    .bd-receipt .r-shop { font-size: 1.35em; font-weight: 700; line-height: 1.2; }
    .bd-receipt .r-small { font-size: .9em; }
    .bd-receipt .r-urdu { font-size: 1em; line-height: 2; }
    .bd-receipt .r-rule { border-top: 1px dashed #000; margin: 2mm 0; }
    .bd-receipt .r-title { display: flex; justify-content: space-between; font-weight: 700; font-size: 1.05em; }
    .bd-receipt .r-items td { padding: 0; vertical-align: top; }
    .bd-receipt .r-items .r-name td { padding-top: 1.2mm; font-weight: 600; }
    .bd-receipt .r-items .r-calc td { font-size: .95em; }
    .bd-receipt .r-totals td { padding: .3mm 0; }
    .bd-receipt .r-strong td { font-weight: 700; font-size: 1.15em; }
    .bd-receipt .r-section { font-weight: 700; margin-top: 1.5mm; }
    .bd-receipt .r-foot { text-align: center; margin-top: 2mm; }
    .bd-receipt .r-barcode { height: 12mm; width: 90%; margin: 2mm auto 0; }
    .bd-receipt .r-powered { text-align: center; font-size: .8em; margin-top: 2mm; color: #333; }

    /* A4 page */
    .bd-a4 { width: 186mm; min-height: 270mm; font-size: 10pt; line-height: 1.4; display: flex; flex-direction: column; }
    .bd-a4 .a-head { display: flex; gap: 6mm; align-items: flex-start; border-bottom: 2px solid #000; padding-bottom: 4mm; }
    .bd-a4 .a-logo { max-height: 22mm; max-width: 45mm; object-fit: contain; }
    .bd-a4 .a-shop { flex: 1; }
    .bd-a4 .a-shop-name { font-size: 18pt; font-weight: 700; line-height: 1.15; }
    .bd-a4 .a-urdu { line-height: 2; }
    .bd-a4 .a-doc { text-align: right; }
    .bd-a4 .a-doc-title { font-size: 16pt; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
    .bd-a4 .a-parties { display: flex; justify-content: space-between; gap: 8mm; margin: 5mm 0; }
    .bd-a4 .a-label { font-size: 8pt; text-transform: uppercase; letter-spacing: .06em; color: #555; }
    .bd-a4 .a-items th { font-size: 8.5pt; text-transform: uppercase; letter-spacing: .04em; text-align: left; border-bottom: 1.5px solid #000; padding: 1.5mm 1.5mm; }
    .bd-a4 .a-items td { border-bottom: 1px solid #ccc; padding: 1.5mm; vertical-align: top; }
    .bd-a4 .a-items .text-end { text-align: right; }
    .bd-a4 .a-note { font-size: 8.5pt; color: #444; }
    .bd-a4 .a-summary { display: flex; justify-content: space-between; align-items: flex-start; gap: 8mm; margin-top: 5mm; }
    .bd-a4 .a-totals { width: 75mm; }
    .bd-a4 .a-totals td { padding: 1mm 1.5mm; }
    .bd-a4 .a-strong td { font-weight: 700; font-size: 12pt; border-top: 1.5px solid #000; }
    .bd-a4 .a-section-title { font-weight: 700; margin: 4mm 0 1mm; }
    .bd-a4 .a-footer { margin-top: auto; padding-top: 10mm; display: flex; justify-content: space-between; align-items: flex-end; gap: 10mm; font-size: 9pt; }
    .bd-a4 .a-sign { border-top: 1px solid #000; width: 55mm; text-align: center; padding-top: 1mm; }
    .bd-a4 .a-powered { text-align: center; font-size: 7.5pt; color: #666; margin-top: 4mm; }
</style>
