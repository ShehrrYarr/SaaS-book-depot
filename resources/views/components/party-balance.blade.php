{{--
    A customer's or supplier's balance in words: "Rs. 1,200" owed, an
    advance, or settled.
    <x-party-balance :amount="$customer->balance" />            (customer: they owe you)
    <x-party-balance :amount="$supplier->balance" supplier />   (supplier: you owe them)
--}}
@props(['amount', 'supplier' => false, 'large' => false])

@php
    $sign = \App\Support\Decimal::cmp($amount ?? 0, 0);
@endphp

<span {{ $attributes->class(['fw-semibold' => $sign !== 0, 'fs-4' => $large]) }}>
    @if ($sign > 0)
        <span @class(['text-warning' => ! $supplier, 'text-danger' => $supplier])>{{ money($amount) }}</span>
        <span class="d-block fs-11 fw-normal text-muted">{{ $supplier ? 'you owe' : 'owes you' }}</span>
    @elseif ($sign < 0)
        <span class="text-success">{{ money(ltrim((string) $amount, '-')) }}</span>
        <span class="d-block fs-11 fw-normal text-muted">{{ $supplier ? 'paid in advance' : 'in advance' }}</span>
    @else
        <span class="text-muted">Settled</span>
    @endif
</span>
