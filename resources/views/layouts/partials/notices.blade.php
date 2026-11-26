{{--
    Page-level notices, rendered with every page (outside the persisted
    header and sidebar) so they're always current.
--}}
@if ($area === 'shop' && isset($currentShop))
    @php($support = \App\Support\Impersonation::current())

    @if ($support)
        <div class="alert alert-warning d-flex flex-wrap align-items-center gap-3" role="alert">
            <i class="ri-user-shared-line fs-4"></i>
            <div class="flex-grow-1">
                <strong>Support session.</strong>
                You’re signed in to {{ $currentShop->name }} as {{ auth('web')->user()?->name }}.
                Everything you do here is recorded under {{ $support['admin_name'] }}.
                @if ($reason = $currentShop->blockedReason())
                    <span class="d-block">This shop is <strong>{{ $reason }}</strong>, so its own staff can’t sign in.</span>
                @endif
            </div>
            <form method="POST" action="{{ route('shop.impersonation.leave') }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-warning">
                    <i class="ri-arrow-go-back-line me-1"></i>Return to Super Admin
                </button>
            </form>
        </div>
    @endif

    @if ($currentShop->isExpiringSoon())
        @php($days = $currentShop->daysUntilExpiry())
        <div class="alert alert-info d-flex align-items-center gap-3" role="status">
            <i class="ri-time-line fs-4"></i>
            <div>
                Your {{ config('app.name') }} subscription ends
                <strong>{{ match ($days) { 0 => 'today', 1 => 'tomorrow', default => "in {$days} days" } }}</strong>
                ({{ $currentShop->expires_at->format('j M Y') }}). Contact {{ config('bookdepot.support.name') }} to renew.
            </div>
        </div>
    @endif
@endif

@if (session('toast'))
    <div x-data x-init="BookDepot.toast(@js(session('toast')))"></div>
@endif
