<?php

namespace App\Livewire\Shop\SaleReturns;

use App\Livewire\Concerns\ConfirmsVoid;
use App\Models\SaleReturn;
use App\Support\WhatsApp;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** One customer return: items, how it was settled; print or void it (sales.void). */
#[Layout('layouts::app', ['area' => 'shop'])]
class Show extends Component
{
    use ConfirmsVoid;

    public SaleReturn $saleReturn;

    public function mount(): void
    {
        abort_unless($this->saleReturn->isVisibleTo(Auth::guard('web')->user()), 403);
    }

    protected function voidable(): SaleReturn
    {
        return $this->saleReturn;
    }

    protected function voidPermission(): string
    {
        return 'sales.void';
    }

    public function render(): View
    {
        $this->saleReturn->load(['customer', 'user', 'voidedBy', 'sale', 'exchangeSale', 'shift', 'items.variant.product', 'refunds.account']);

        return view('livewire.shop.sale-returns.show', [
            'return' => $this->saleReturn,
            'whatsapp' => WhatsApp::forReturn($this->saleReturn),
        ])->title($this->saleReturn->number);
    }
}
