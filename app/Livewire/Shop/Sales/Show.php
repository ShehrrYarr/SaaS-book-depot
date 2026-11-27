<?php

namespace App\Livewire\Shop\Sales;

use App\Livewire\Concerns\ConfirmsVoid;
use App\Models\Sale;
use App\Support\Decimal;
use App\Support\WhatsApp;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * One sale: items, payments, returns; print, share on WhatsApp, void
 * (sales.void). Returns and exchanges are made at the till.
 */
#[Layout('layouts::app', ['area' => 'shop'])]
class Show extends Component
{
    use ConfirmsVoid;

    public Sale $sale;

    public function mount(): void
    {
        abort_unless($this->sale->isVisibleTo(Auth::guard('web')->user()), 403);
    }

    protected function voidable(): Sale
    {
        return $this->sale;
    }

    protected function voidPermission(): string
    {
        return 'sales.void';
    }

    public function render(): View
    {
        $this->sale->load(['customer', 'user', 'voidedBy', 'shift', 'salesOrder', 'items.variant.product', 'items.classSet.grade', 'payments.account', 'returns', 'exchangeReturn.items']);

        $returnable = $this->sale->items->contains(fn ($item) => Decimal::isPositive($item->returnableQuantity()));

        return view('livewire.shop.sales.show', [
            'canReturn' => ! $this->sale->isVoided() && $returnable && Auth::guard('web')->user()->can('pos.access'),
            'whatsapp' => WhatsApp::forSale($this->sale),
            'hasDiscounts' => $this->sale->items->contains(fn ($item) => Decimal::isPositive($item->discount)),
            'hasTax' => Decimal::isPositive($this->sale->tax),
        ])->title($this->sale->number);
    }
}
