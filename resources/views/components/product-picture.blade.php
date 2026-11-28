{{--
    An item's picture, or its drawn stand-in when it has none: a small
    coloured square with its initials (sm, md) or a book cover with its name
    (lg). The till draws the same stand-in in pos.js. Styles: custom.scss.

    <x-product-picture :product="$product" />
    <x-product-picture :product="$product" :variant="$variant" size="lg" />
    <x-product-picture :product="$product" :url="$previewUrl" size="lg" />   (a picture not saved yet)
--}}
@props(['product', 'variant' => null, 'url' => null, 'size' => 'sm'])
@php
    $src = $url ?? ($variant ? $variant->imageUrl() : $product->imageUrl());
@endphp
@if ($src)
    <img src="{{ $src }}" alt="" loading="lazy" {{ $attributes->class(['bd-pic', 'bd-pic-'.$size]) }}>
@else
    <span {{ $attributes->class(['bd-pic', 'bd-pic-'.$size, 'bd-standin', 'bd-tone-'.$product->tone()]) }} aria-hidden="true">
        @if ($size === 'lg')
            <span class="bd-standin-cover"><span class="bd-standin-title">{{ $product->name ?: 'New item' }}</span></span>
        @else
            {{ $product->initials() }}
        @endif
    </span>
@endif
