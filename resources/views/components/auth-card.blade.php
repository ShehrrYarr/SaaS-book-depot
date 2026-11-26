{{-- Centred card on Herozi's auth background, used by the login and "Find your shop" pages. --}}
<div class="account-pages">
    <img src="{{ asset('assets/images/auth/auth_bg.jpeg') }}" alt="" class="auth-bg light">
    <img src="{{ asset('assets/images/auth/auth_bg_dark.jpg') }}" alt="" class="auth-bg dark">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6 col-xl-5">
                <div class="card card-body border-0 p-6 p-sm-8">
                    {{ $slot }}
                </div>
                @isset($footer)
                    <div class="text-center text-muted fs-13 mt-4">{{ $footer }}</div>
                @endisset
            </div>
        </div>
    </div>
</div>
