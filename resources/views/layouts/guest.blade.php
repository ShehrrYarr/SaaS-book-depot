{{--
    Layout for pages outside the app shell: the home page now, and the login
    and "Find your shop" pages in Phase 1. No header or sidebar.

    Works both for Livewire pages (#[Layout('layouts::guest')], content in
    $slot) and for plain Blade views (@extends('layouts.guest'), content in
    the "content" section).
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-100">

<head>
    @include('layouts.partials.head', ['themeScript' => 'layout-auth', 'title' => $title ?? View::yieldContent('title')])
</head>

<body>
    {{ $slot ?? '' }}
    @yield('content')

    @if (session('toast'))
        <div x-data x-init="BookDepot.toast(@js(session('toast')))"></div>
    @endif

    @livewireScripts
</body>

</html>
