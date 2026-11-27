<?php

namespace App\Livewire\Shop\Orders;

use App\Livewire\Shop\Orders\Concerns\EditsDocument;
use App\Models\Customer;
use App\Models\SalesOrder;
use App\Services\Orders\SaveSalesOrder;
use App\Services\Sales\SaleRefused;
use App\Support\DateInput;
use App\Support\Decimal;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * New or edit sales order (permission: orders.manage). Delivered lines stay
 * (their quantity can't go below what's delivered). ?customer=ID picks the
 * customer.
 */
#[Layout('layouts::app', ['area' => 'shop'])]
class Form extends Component
{
    use EditsDocument;

    #[Locked]
    public ?int $orderId = null;

    public function mount(?SalesOrder $order = null): void
    {
        if ($order?->exists) {
            abort_if($order->isClosed(), 403, 'This order is closed.');
            $this->orderId = $order->id;
            $this->customerId = (string) $order->customer_id;
            $this->date = DateInput::format($order->order_date);
            $this->secondDate = $order->delivery_date ? DateInput::format($order->delivery_date) : '';
            $this->taxRate = $order->tax_rate !== null ? (string) $order->tax_rate : '';
            $this->note = (string) $order->note;
            $this->loadLines($order->items, keepIds: true);

            return;
        }

        $this->date = DateInput::today();
        $customerId = (int) request()->query('customer');
        if ($customerId && Customer::query()->listed()->whereKey($customerId)->exists()) {
            $this->customerId = (string) $customerId;
        }
    }

    public function save(SaveSalesOrder $saver): void
    {
        $this->authorize('orders.manage');
        $this->validate($this->lineRules() + [
            'date' => DateInput::rules(),
            'secondDate' => ['nullable', 'date_format:d/m/Y'],
        ], $this->lineMessages(), $this->lineAttributes() + ['secondDate' => 'delivery date']);

        foreach ($this->lines as $i => $line) {
            if (is_numeric($line['quantity']) && Decimal::cmp($line['quantity'], $line['delivered']) < 0) {
                throw ValidationException::withMessages(["lines.$i.quantity" => qty($line['delivered']).' delivered already.']);
            }
        }

        $customer = $this->customer() ?? throw ValidationException::withMessages(['customerId' => 'Choose the customer or school.']);

        try {
            $order = $saver->handle(
                $this->orderId ? SalesOrder::query()->findOrFail($this->orderId) : null,
                $customer, DateInput::parse($this->date), DateInput::parse($this->secondDate),
                $this->linesForSaving(), $this->taxRate, $this->note,
            );
        } catch (SaleRefused|InvalidArgumentException $e) {
            throw ValidationException::withMessages(['lines' => $e->getMessage()]);
        }

        session()->flash('toast', ['message' => "Saved {$order->number}."]);
        $this->redirectRoute('shop.orders.show', ['order' => $order], navigate: true);
    }

    public function render(): View
    {
        $order = $this->orderId ? SalesOrder::query()->find($this->orderId) : null;

        return view('livewire.shop.orders.form', $this->viewData() + [
            'kind' => 'order',
            'heading' => $order ? "Edit {$order->number}" : 'New sales order',
            'listRoute' => route('shop.orders.index'),
            'listLabel' => 'Sales orders',
            'secondDateLabel' => 'Deliver by',
            'cancelUrl' => $order ? route('shop.orders.show', $order) : route('shop.orders.index'),
        ])->title($order ? "Edit {$order->number}" : 'New sales order');
    }
}
