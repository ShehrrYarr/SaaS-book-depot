<?php

namespace App\Livewire\Shop\Orders;

use App\Models\SalesOrder;
use App\Services\Orders\SaveSalesOrder;
use App\Services\Sales\SaleRefused;
use App\Support\Decimal;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * One sales order: what's ordered, delivered and left; its deliveries and
 * advances. Deliver, receive an advance, edit, print or cancel the rest
 * (permission: orders.manage).
 */
#[Layout('layouts::app', ['area' => 'shop'])]
class Show extends Component
{
    public SalesOrder $order;

    public bool $showCancel = false;

    public string $cancelReason = '';

    public function confirmCancel(): void
    {
        $this->cancelReason = '';
        $this->resetErrorBag();
        $this->showCancel = true;
    }

    public function closeCancel(): void
    {
        $this->showCancel = false;
    }

    public function cancel(SaveSalesOrder $orders): void
    {
        $this->authorize('orders.manage');
        $this->validate(['cancelReason' => ['required', 'string', 'max:255']], [], ['cancelReason' => 'reason']);

        try {
            $orders->cancel($this->order, $this->cancelReason);
        } catch (SaleRefused|InvalidArgumentException $e) {
            $this->addError('cancelReason', $e->getMessage());

            return;
        }

        $this->showCancel = false;
        $this->dispatch('toast', message: "{$this->order->number} cancelled.");
    }

    public function render(): View
    {
        $this->order->load(['customer', 'user', 'cancelledBy', 'quotation', 'items.variant.product.baseUnit', 'items.variant.stockLevels', 'sales.user', 'payments']);

        $advances = $this->order->payments->reject->isVoided()->where('direction', 'in');
        $delivered = $this->order->sales->reject->isVoided();

        return view('livewire.shop.orders.show', [
            'advanceTotal' => Decimal::sum($advances->pluck('amount')),
            'deliveredTotal' => Decimal::sum($delivered->pluck('total')),
            'canDeliver' => $this->order->canDeliver(),
        ])->title($this->order->number);
    }
}
