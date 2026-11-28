{{--
    Shared <head> for every BookDepot page.

    Expects: $themeScript ('layout-default' for the app shell, 'layout-auth'
    for guest pages) and optionally $title.

    Scripts are loaded here rather than at the end of <body>. During
    wire:navigate, Livewire runs each <head> script only once but re-runs
    <body> scripts on every page switch, and these libraries must start once.
--}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ filled($title ?? null) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
<link rel="icon" type="image/png" href="{{ asset('assets/images/Favicon.png') }}">

{{-- Herozi theme settings: sets data-* attributes on <html> before first paint --}}
<script src="{{ asset('assets/js/layout/'.($themeScript ?? 'layout-default').'.js') }}"></script>
<script src="{{ asset('assets/js/layout/layout.js') }}"></script>

{{-- Styles --}}
<link rel="stylesheet" href="{{ asset('assets/libs/choices.js/public/assets/styles/choices.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/libs/simplebar/simplebar.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/libs/air-datepicker/air-datepicker.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/icons.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}" id="bootstrap-style">
<link rel="stylesheet" href="{{ asset('assets/css/app.min.css') }}" id="app-style">
<link rel="stylesheet" href="{{ asset('assets/css/custom.min.css') }}" id="custom-style">
<style>
    [x-cloak] { display: none !important; }

    /* Printing an app page (reports): only the page content, no sidebar, header or filters. */
    @media print {
        @page { size: A4; margin: 12mm; }
        .app-header, .app-sidebar, .footer, #progress-scroll, .d-print-none { display: none !important; }
        .app-wrapper { margin: 0 !important; padding: 0 !important; overflow: visible !important; min-height: 0 !important; }
        body { background: #fff !important; }
        .card { box-shadow: none !important; border: 1px solid #dee2e6 !important; break-inside: avoid; }
        .table-responsive { overflow: visible !important; }
        a { color: inherit !important; text-decoration: none !important; }
    }
</style>
@livewireStyles

{{-- Vendor libraries (ApexCharts is large, so it's loaded on demand by spa.js) --}}
<script src="{{ asset('assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('assets/libs/simplebar/simplebar.min.js') }}"></script>
<script src="{{ asset('assets/libs/choices.js/public/assets/scripts/choices.min.js') }}"></script>
<script src="{{ asset('assets/libs/sweetalert2/sweetalert2.min.js') }}"></script>
<script src="{{ asset('assets/libs/air-datepicker/air-datepicker.js') }}"></script>

{{-- BookDepot SPA layer --}}
<script>
    window.BookDepot = Object.assign(window.BookDepot || {}, {
        assets: { apexcharts: @js(asset('assets/libs/apexcharts/apexcharts.min.js')) },
    });
</script>
<script src="{{ asset('assets/js/bookdepot/spa.js') }}"></script>
<script src="{{ asset('assets/js/bookdepot/busy.js') }}"></script>
<script src="{{ asset('assets/js/bookdepot/alpine-components.js') }}"></script>
<script src="{{ asset('assets/js/bookdepot/pos.js') }}"></script>

@stack('head')
