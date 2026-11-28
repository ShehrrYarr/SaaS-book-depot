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

    @if (\App\Support\Demo::enabled() && ! $support)
        @php($demoUser = auth('web')->user())
        @php($demoRole = $demoUser?->getRoleNames()->first())
        <div class="alert alert-primary d-flex flex-wrap align-items-center gap-3" role="status">
            <i class="ri-book-open-line fs-4"></i>
            <div class="flex-grow-1">
                <strong>This is the {{ config('app.name') }} demo.</strong>
                You’re {{ $demoUser?->name }}, {{ $demoRole }} at {{ $currentShop->name }}.
                Try anything you like: whatever you change is cleared every night at {{ \App\Support\Demo::resetTime() }}.
                @if ($demoRole !== \App\Support\Permissions\DefaultRoles::SHOP_ADMIN)
                    When the till asks for a manager’s PIN, use <strong>{{ \Database\Seeders\DemoSalesSeeder::OWNER_PIN }}</strong>.
                @endif
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('home') }}#roles" class="btn btn-sm btn-outline-primary">Try another role</a>
                <a href="{{ \App\Support\WhatsApp::contact('Assalam-o-Alaikum, I tried the '.config('app.name').' demo and I’d like to know more for my shop.') }}"
                   target="_blank" rel="noopener" class="btn btn-sm btn-success">
                    <i class="ri-whatsapp-line me-1"></i>Ask us on WhatsApp
                </a>
            </div>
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
