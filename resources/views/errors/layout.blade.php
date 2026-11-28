{{--
    Error pages (403, 404, 419, 429, 500, 503). Kept standalone, without the
    app shell, so they render even when the error came from the app itself.
--}}
<!DOCTYPE html>
<html lang="en" class="h-100">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/Favicon.png') }}">
    <script src="{{ asset('assets/js/layout/layout-auth.js') }}"></script>
    <script src="{{ asset('assets/js/layout/layout.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('assets/css/icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.min.css') }}">
</head>

<body class="h-100">
    <main class="h-100 d-flex align-items-center justify-content-center p-4">
        <div class="text-center" style="max-width: 30rem">
            <div class="avatar avatar-xl rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center mb-4">
                <i class="@yield('icon', 'ri-error-warning-line') fs-1"></i>
            </div>
            <p class="text-muted fw-semibold mb-1">Error @yield('code')</p>
            <h1 class="h3 mb-3">@yield('title')</h1>
            <p class="text-muted mb-4">@yield('message')</p>
            <div class="hstack gap-2 justify-content-center">
                <button type="button" class="btn btn-light" onclick="history.length > 1 ? history.back() : location.assign('{{ url('/') }}')">
                    <i class="ri-arrow-left-line me-1"></i>Go back
                </button>
                @yield('action')
            </div>
        </div>
    </main>
</body>

</html>
