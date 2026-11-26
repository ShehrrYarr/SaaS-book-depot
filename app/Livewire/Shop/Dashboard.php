<?php

namespace App\Livewire\Shop;

use App\Support\Tenancy\CurrentShop;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** The shop's home screen. Sales, stock and cash figures arrive with the POS and catalog (Phase 5 dashboard). */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Dashboard')]
class Dashboard extends Component
{
    public function render(): View
    {
        $shop = CurrentShop::getOrFail();
        $user = Auth::guard('web')->user();

        return view('livewire.shop.dashboard', [
            'shop' => $shop,
            'user' => $user,
            'staffCount' => $shop->users()->where('is_active', true)->count(),
            'roleCount' => $shop->roles()->count(),
            'role' => $user->primaryRole(),
        ]);
    }
}
