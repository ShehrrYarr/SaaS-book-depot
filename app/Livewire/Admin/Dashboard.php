<?php

namespace App\Livewire\Admin;

use App\Enums\ShopStatus;
use App\Models\Shop;
use App\Models\User;
use App\Services\Reports\PlatformActivity;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::app', ['area' => 'admin'])]
#[Title('Platform dashboard')]
class Dashboard extends Component
{
    public function render(PlatformActivity $activity): View
    {
        $today = today();
        $notSuspended = fn ($query) => $query->where('status', '!=', ShopStatus::Suspended);

        $stats = [
            'total' => Shop::count(),
            'active' => Shop::where('status', ShopStatus::Active)->count(),
            'trial' => Shop::where('status', ShopStatus::Trial)->count(),
            'suspended' => Shop::where('status', ShopStatus::Suspended)->count(),
            'expired' => Shop::where($notSuspended)->whereDate('expires_at', '<', $today)->count(),
            'expiring' => Shop::where($notSuspended)
                ->whereBetween('expires_at', [$today->toDateString(), $today->copy()->addDays(Shop::EXPIRY_WARNING_DAYS)->toDateString()])
                ->count(),
            'staff' => User::count(),
        ];

        // New shops per month over the last 12 months.
        $start = now()->startOfMonth()->subMonths(11);
        $perMonth = Shop::query()
            ->where('created_at', '>=', $start)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as total")
            ->groupBy('month')
            ->pluck('total', 'month');
        $months = collect(range(0, 11))->map(fn (int $i) => $start->copy()->addMonths($i));

        return view('livewire.admin.dashboard', [
            'stats' => $stats,
            'usage' => $activity->totals(),
            'monthly' => $activity->monthly(),
            'busiest' => $activity->busiestShops(),
            'growth' => [
                'labels' => $months->map(fn ($month) => $month->format('M y'))->all(),
                'data' => $months->map(fn ($month) => (int) ($perMonth[$month->format('Y-m')] ?? 0))->all(),
            ],
            'recentShops' => Shop::withCount('users')->latest()->limit(6)->get(),
            'endingShops' => Shop::where($notSuspended)
                ->whereNotNull('expires_at')
                ->whereDate('expires_at', '<=', $today->copy()->addDays(14))
                ->orderBy('expires_at')
                ->limit(6)
                ->get(),
        ]);
    }
}
