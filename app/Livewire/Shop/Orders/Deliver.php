<?php

namespace App\Livewire\Shop\Orders;

use App\Models\Account;
use App\Models\SalesOrder;
use App\Services\Inventory\InsufficientStock;
use App\Services\Orders\DeliverOrder;
use App\Services\Sales\SaleRefused;
use App\Support\DateInput;
use App\Support\Decimal;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Deliver part of a sales order (permission: orders.manage): how many of each
 * line go out now. Saving makes one invoice at the order's prices; anything
 * not paid on delivery goes on the customer's account.
 */
#[Layout('layouts::app', ['area' => 'shop'])]
class Deliver extends Component
{
    public SalesOrder $order;

    /** @var array<int, string> order item id => quantity now */
    public array $quantities = [];

    public string $date = '';

    public string $paidNow = '';

    public string $paidVia = '';

    public string $reference = '';

    public string $note = '';

    public function mount(): void
    {
        abort_unless($this->order->canDeliver(), 403, 'Nothing is left to deliver on this order.');
        $this->date = DateInput::today();
        $this->paidVia = (string) $this->options()->first()['key'];
        foreach ($this->order->items as $item) {
            $this->quantities[$item->id] = Decimal::isPositive($item->remainingQuantity()) ? Decimal::trim($item->remainingQuantity()) : '';
        }
    }

    private function options(): Collection
    {
        return Account::paymentOptions();
    }

    public function save(DeliverOrder $deliver): void
    {
        $this->authorize('orders.manage');
        $this->validate([
            'quantities.*' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'date' => DateInput::rules(),
            'paidNow' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'paidVia' => ['nullable', Rule::in($this->options()->pluck('key'))],
            'reference' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [], ['quantities.*' => 'quantity', 'paidNow' => 'amount paid', 'paidVia' => 'account']);

        foreach ($this->order->items as $item) {
            $quantity = $this->quantities[$item->id] ?? '';
            if (is_numeric($quantity) && Decimal::cmp($quantity, $item->remainingQuantity()) > 0) {
                throw ValidationException::withMessages(["quantities.{$item->id}" => 'Only '.qty($item->remainingQuantity()).' left to deliver.']);
            }
        }

        $option = $this->options()->firstWhere('key', $this->paidVia);
        $payment = is_numeric($this->paidNow) && Decimal::isPositive($this->paidNow) && $option ? [
            'amount' => Decimal::round($this->paidNow, 2),
            'account' => Account::query()->findOrFail($option['account_id']),
            'method' => $option['method'],
            'reference_no' => $this->reference,
        ] : null;

        try {
            $sale = $deliver->handle($this->order, $this->quantities, DateInput::parse($this->date), $payment, $this->note);
        } catch (InsufficientStock $e) {
            throw ValidationException::withMessages(['quantities' => 'Only '.qty($e->available)." of {$e->variant->displayName()} is in stock."]);
        } catch (SaleRefused|InvalidArgumentException $e) {
            throw ValidationException::withMessages(['quantities' => $e->getMessage()]);
        }

        session()->flash('toast', ['message' => "Delivered: {$sale->number}."]);
        $this->redirectRoute('shop.sales.show', ['sale' => $sale], navigate: true);
    }

    public function render(): View
    {
        $this->order->load(['customer', 'items.variant.product.baseUnit', 'items.variant.stockLevels']);

        $value = '0';
        foreach ($this->order->items as $item) {
            $quantity = $this->quantities[$item->id] ?? '';
            if (is_numeric($quantity) && Decimal::isPositive($quantity)) {
                $gross = Decimal::mul($quantity, $item->unit_price);
                $value = Decimal::add($value, Decimal::sub($gross, Decimal::div(Decimal::mul($gross, $item->discount_percent), 100)));
            }
        }

        return view('livewire.shop.orders.deliver', [
            'options' => $this->options(),
            'value' => Decimal::round($value, 2),
        ])->title("Deliver {$this->order->number}");
    }
}
