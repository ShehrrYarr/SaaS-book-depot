{{--
    Main app shell (Herozi vertical layout) used by every logged-in area.

    Livewire page components select it with #[Layout('layouts::app', ['area' => '…'])].
    The header and sidebar sit inside @persist blocks, so wire:navigate keeps
    them mounted (scroll position, open menu groups) and only swaps the page
    content in <main>. The area name is part of the persist key, so moving to
    a different area (e.g. Super Admin → a shop) rebuilds the chrome.

    Variables: $area (which sidebar menu to show), $title (page title),
    $chrome (false: no header, sidebar or footer; the page draws its own top
    bar and includes layouts.partials.notices itself. The till uses this).
--}}
@php
    $area = $area ?? 'dev';
    $chrome = $chrome ?? true;
    $homeUrl = match ($area) {
        'admin' => route('admin.dashboard'),
        'shop' => route('shop.dashboard'),
        'dev' => route('dev.playground'),
        default => url('/'),
    };
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-100">

<head>
    @include('layouts.partials.head', ['themeScript' => 'layout-default'])
</head>

<body @class(['bd-bare' => ! $chrome])>
    @unless ($chrome)
        {{ $slot }}
    @else
    @persist('header-'.$area)
        @include('layouts.partials.header', ['area' => $area, 'homeUrl' => $homeUrl])
    @endpersist

    @persist('sidebar-'.$area)
        @include('layouts.partials.sidebar', ['area' => $area, 'homeUrl' => $homeUrl])
    @endpersist

    <main class="app-wrapper">
        <div class="app-container">
            @include('layouts.partials.notices', ['area' => $area])
            {{ $slot }}
        </div>
    </main>

    @include('layouts.partials.footer')

    {{-- Herozi's circular scroll-to-top button (behaviour lives in spa.js) --}}
    <div class="progress-wrap d-flex align-items-center justify-content-center cursor-pointer h-40px w-40px position-fixed" id="progress-scroll" role="button" aria-label="Scroll to top">
        <svg class="progress-circle w-100 h-100 position-absolute" viewBox="0 0 100 100" aria-hidden="true">
            <circle cx="50" cy="50" r="45" class="progress" />
        </svg>
        <i class="ri-arrow-up-line fs-16 z-1 position-relative text-primary"></i>
    </div>
    @endunless

    @livewireScripts
</body>

</html>
