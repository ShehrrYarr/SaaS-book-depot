{{-- Status badge plus an expiry hint ("Expired", "Ends in 3 days"). --}}
@props(['shop'])

<span class="badge {{ $shop->status->badgeClass() }}">{{ $shop->status->label() }}</span>
@if ($shop->isExpired())
    <span class="badge bg-danger-subtle text-danger">Expired</span>
@elseif ($shop->isExpiringSoon())
    @php($days = $shop->daysUntilExpiry())
    <span class="badge bg-warning-subtle text-warning">{{ $days === 0 ? 'Ends today' : "Ends in {$days} ".str('day')->plural($days) }}</span>
@endif
