<?php

namespace App\Livewire\Shop\Quotations;

use App\Enums\QuotationStatus;
use App\Models\Quotation;
use App\Services\Orders\SaveSalesOrder;
use App\Services\Sales\SaleRefused;
use App\Support\Audit;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** One quotation: print, edit, turn into a sales order, or cancel (permission: orders.manage). */
#[Layout('layouts::app', ['area' => 'shop'])]
class Show extends Component
{
    public Quotation $quotation;

    public function convert(SaveSalesOrder $orders): void
    {
        $this->authorize('orders.manage');
        if (! $this->quotation->isOpen()) {
            return;
        }

        $lines = $this->quotation->items->map(fn ($item) => [
            'product_unit_id' => $item->product_unit_id,
            'quantity' => (string) $item->quantity,
            'unit_price' => (string) $item->unit_price,
            'discount_percent' => (string) $item->discount_percent,
        ]);

        if ($lines->contains(fn ($line) => $line['product_unit_id'] === null)) {
            $this->dispatch('toast', message: 'An item’s unit no longer exists. Edit the quotation first.', type: 'error');

            return;
        }

        try {
            $order = $orders->handle(null, $this->quotation->customer, today(), null, $lines->all(),
                $this->quotation->tax_rate !== null ? (string) $this->quotation->tax_rate : null, $this->quotation->note, $this->quotation);
        } catch (SaleRefused|InvalidArgumentException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');

            return;
        }

        session()->flash('toast', ['message' => "Made {$order->number} from {$this->quotation->number}."]);
        $this->redirectRoute('shop.orders.show', ['order' => $order], navigate: true);
    }

    public function cancel(): void
    {
        $this->authorize('orders.manage');
        if (! $this->quotation->isOpen()) {
            return;
        }

        $this->quotation->update(['status' => QuotationStatus::Cancelled]);
        Audit::record('quotation.cancelled', "Cancelled {$this->quotation->number}", $this->quotation);
        $this->dispatch('toast', message: "{$this->quotation->number} cancelled.");
    }

    public function render(): View
    {
        $this->quotation->load(['customer', 'user', 'items.variant.product', 'salesOrder']);

        return view('livewire.shop.quotations.show')->title($this->quotation->number);
    }
}
