{{-- A shop's logo, or its initials when it has none. --}}
@props(['shop', 'size' => ''])

@if ($shop->logoUrl())
    <img src="{{ $shop->logoUrl() }}" alt="" {{ $attributes->class(['avatar rounded-2 object-fit-contain bg-light', "avatar-{$size}" => $size]) }}>
@else
    <span {{ $attributes->class(['avatar avatar-title rounded-2 bg-primary-subtle text-primary fw-semibold d-inline-flex align-items-center justify-content-center flex-shrink-0', "avatar-{$size}" => $size]) }}>{{ $shop->initials() }}</span>
@endif
