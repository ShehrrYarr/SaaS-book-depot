{{-- Placeholder home page. Phase 1 replaces it with the "Find your shop" page. --}}
@extends('layouts.guest')

@section('title', 'Welcome')

@section('content')
    <div class="account-pages">
        <img src="{{ asset('assets/images/auth/auth_bg.jpeg') }}" alt="" class="auth-bg light">
        <img src="{{ asset('assets/images/auth/auth_bg_dark.jpg') }}" alt="" class="auth-bg dark">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-6 col-xl-5">
                    <div class="card card-body border-0 p-6 p-sm-8 text-center">
                        <div class="d-flex justify-content-center mb-4">
                            <span class="avatar avatar-lg rounded-3 bg-primary text-white d-inline-flex align-items-center justify-content-center">
                                <i class="ri-book-open-line fs-3"></i>
                            </span>
                        </div>
                        <h4 class="fw-semibold mb-2">{{ config('app.name') }}</h4>
                        <p class="text-muted mb-0">
                            Book depot and school supply management. Shop sign-in pages arrive in Phase 1.
                        </p>

                        @if (app()->environment('local'))
                            <div class="d-grid gap-2 mt-6">
                                <a href="{{ route('dev.playground') }}" class="btn btn-primary">
                                    <i class="ri-flask-line me-1"></i>Open the SPA playground
                                </a>
                                <a href="{{ route('dev.herozi') }}" class="btn btn-light">
                                    <i class="ri-palette-line me-1"></i>Herozi demo pages
                                </a>
                            </div>
                            <p class="text-muted fs-12 mt-4 mb-0">These links appear only on a local machine.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
