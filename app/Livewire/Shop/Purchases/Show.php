<?php

namespace App\Livewire\Shop\Purchases;

use App\Livewire\Concerns\ConfirmsVoid;
use App\Models\PurchaseBill;
use App\Support\Decimal;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** One purchase bill: its items, payments and returns (permission: suppliers.manage). */
#[Layout('layouts::app', ['area' => 'shop'])]
class Show extends Component
{
    use ConfirmsVoid;

    public PurchaseBill $bill;

    protected function voidable(): PurchaseBill
    {
        return $this->bill;
    }

    protected function voidPermission(): string
    {
        return 'suppliers.manage';
    }

    public function render(): View
    {
        $this->bill->load(['supplier', 'user', 'voidedBy', 'items.variant.product.baseUnit', 'payments.account', 'returns']);

        $activePayments = $this->bill->payments->reject->isVoided();
        $returnable = $this->bill->items->contains(fn ($item) => Decimal::isPositive($item->returnableQuantity()));

        return view('livewire.shop.purchases.show', [
            'paid' => Decimal::sum($activePayments->pluck('amount')),
            'activePayments' => $activePayments,
            'canReturn' => ! $this->bill->isVoided() && $returnable,
        ])->title($this->bill->number);
    }
}
