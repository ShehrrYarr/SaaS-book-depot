<?php

namespace App\Livewire\Shop\PurchaseReturns;

use App\Livewire\Concerns\ConfirmsVoid;
use App\Models\PurchaseReturn;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** One return to a supplier (permission: suppliers.manage). */
#[Layout('layouts::app', ['area' => 'shop'])]
class Show extends Component
{
    use ConfirmsVoid;

    public PurchaseReturn $purchaseReturn;

    protected function voidable(): PurchaseReturn
    {
        return $this->purchaseReturn;
    }

    protected function voidPermission(): string
    {
        return 'suppliers.manage';
    }

    public function render(): View
    {
        $this->purchaseReturn->load(['supplier', 'bill', 'user', 'voidedBy', 'items.variant.product.baseUnit', 'payments.account']);

        return view('livewire.shop.purchase-returns.show', [
            'return' => $this->purchaseReturn,
            'activePayments' => $this->purchaseReturn->payments->reject->isVoided(),
        ])->title($this->purchaseReturn->number);
    }
}
