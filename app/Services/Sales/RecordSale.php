<?php

namespace App\Services\Sales;

use App\Enums\AccountTransactionType;
use App\Enums\PartyEntryType;
use App\Enums\PaymentMethod;
use App\Enums\PriceLevel;
use App\Enums\StockMovementType;
use App\Models\Account;
use App\Models\Customer;
use App\Models\ProductUnit;
use App\Models\Sale;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\Shift;
use App\Services\Inventory\StockChange;
use App\Services\Inventory\StockService;
use App\Services\Money\AccountLedger;
use App\Services\Money\PartyLedger;
use App\Support\Decimal;
use App\Support\DocumentNumbers;
use App\Support\Tenancy\CurrentShop;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Records a sale (INV-), from the till or a delivery against a sales order:
 *  - order lines delivered are counted on the order first, then the items
 *    leave stock at their average cost (non-stock items like covering just
 *    sell);
 *  - whatever isn't paid (or covered by goods returned in an exchange) goes
 *    on the customer's account; never for the Walk-in Customer, and refused
 *    over the credit limit when the shop blocks that;
 *  - each payment goes into its account.
 *
 * Callers check permissions (price changes, discounts, credit) first.
 */
final class RecordSale
{
    public function __construct(
        private readonly StockService $stock,
        private readonly PartyLedger $parties,
        private readonly AccountLedger $accounts,
    ) {}

    /**
     * Line quantities and prices are per the unit sold. tax_rate is already
     * resolved (the invoice's rate or the item's own).
     *
     * @param  list<array{product_unit_id: int, quantity: string, unit_price: string, list_price?: ?string, discount?: ?string, tax_rate?: ?string, class_set_id?: ?int, sales_order_item_id?: ?int}>  $lines
     * @param  list<array{account: Account, method: PaymentMethod, amount: string, reference_no?: ?string}>  $payments  money kept (after change)
     */
    public function handle(
        Customer $customer,
        array $lines,
        string $discount = '0',
        ?string $taxRate = null,
        array $payments = [],
        ?CarbonInterface $date = null,
        ?Shift $shift = null,
        ?string $tendered = null,
        string $change = '0',
        string $exchangeCredit = '0',
        ?SalesOrder $order = null,
        ?string $clientUuid = null,
        ?string $note = null,
        ?PriceLevel $priceLevel = null,
    ): Sale {
        $date ??= today();
        $shop = CurrentShop::getOrFail();

        if ($lines === []) {
            throw new InvalidArgumentException('A sale needs at least one item.');
        }
        if ($date->isAfter(today())) {
            throw new InvalidArgumentException('A sale can’t be dated in the future.');
        }
        foreach ($lines as $line) {
            if (! is_numeric($line['quantity']) || ! Decimal::isPositive($line['quantity']) || ! is_numeric($line['unit_price']) || Decimal::isNegative($line['unit_price'])) {
                throw new InvalidArgumentException('Each item needs a quantity above zero and a price.');
            }
        }

        $inclusive = (bool) $shop->setting('sales.tax_inclusive', false);
        $math = SaleMath::totals($lines, $discount, $inclusive);

        $paid = '0';
        foreach ($payments as $payment) {
            if (! Decimal::isPositive($payment['amount'])) {
                throw new InvalidArgumentException('Each payment needs an amount above zero.');
            }
            if (! $payment['account']->is_active || ! in_array($payment['method'], $payment['account']->methods(), true)) {
                throw new InvalidArgumentException("{$payment['account']->name} can’t take {$payment['method']->label()} payments.");
            }
            $paid = Decimal::add($paid, Decimal::round($payment['amount'], 2));
        }

        $credit = Decimal::round(Decimal::sub(Decimal::sub($math['total'], $paid), $exchangeCredit), 2);
        if (Decimal::isNegative($credit)) {
            throw new InvalidArgumentException('More was paid than the sale comes to; give the rest as change.');
        }
        if (Decimal::isPositive($credit)) {
            if ($customer->is_walk_in) {
                throw new SaleRefused('Choose the customer to put '.money($credit).' on their account, or take the full amount.');
            }
            if ($shop->blocksOverCreditLimit() && $customer->fresh()->isOverCreditLimit($credit)) {
                throw new SaleRefused("{$customer->name} would go over their credit limit of ".money($customer->credit_limit).' (they owe '.money($customer->fresh()->balance).' now).');
            }
        }

        return DB::transaction(function () use ($customer, $lines, $math, $payments, $paid, $credit, $date, $shift, $tendered, $change, $exchangeCredit, $order, $clientUuid, $note, $taxRate, $inclusive, $shop, $priceLevel) {
            $units = ProductUnit::query()->with(['unit', 'variant.product'])
                ->whereKey(collect($lines)->pluck('product_unit_id'))->get()->keyBy('id');

            $sale = Sale::create([
                'number' => DocumentNumbers::next('sale'),
                'client_uuid' => $clientUuid,
                'shift_id' => $shift?->id,
                'customer_id' => $customer->id,
                'location_id' => $shop->defaultLocation()->id,
                'sales_order_id' => $order?->id,
                'price_level' => $priceLevel ?? $customer->price_level,
                'sale_date' => $date->toDateString(),
                'subtotal' => $math['subtotal'],
                'discount' => $math['discount'],
                'tax_rate' => $taxRate !== null && $taxRate !== '' ? Decimal::round($taxRate, 2) : null,
                'tax_inclusive' => $inclusive,
                'tax' => $math['tax'],
                'total' => $math['total'],
                'paid' => Decimal::round($paid, 2),
                'exchange_credit' => Decimal::round($exchangeCredit, 2),
                'credit' => $credit,
                'tendered' => $tendered !== null ? Decimal::round($tendered, 2) : null,
                'change_due' => Decimal::round($change, 2),
                'items_count' => count($lines),
                'note' => filled($note) ? trim($note) : null,
                'user_id' => Auth::guard('web')->id(),
            ]);

            $changes = [];
            $items = [];
            foreach ($lines as $i => $line) {
                $unit = $units[$line['product_unit_id']] ?? throw new InvalidArgumentException('An item in the sale no longer exists.');
                $variant = $unit->variant;
                $baseQuantity = Decimal::mul($line['quantity'], $unit->factor);
                $row = $math['lines'][$i];

                $items[$i] = $sale->items()->create([
                    'variant_id' => $variant->id,
                    'product_unit_id' => $unit->id,
                    'class_set_id' => $line['class_set_id'] ?? null,
                    'sales_order_item_id' => $line['sales_order_item_id'] ?? null,
                    'item_name' => $variant->displayName(),
                    'unit_label' => $unit->unit->name,
                    'factor' => $unit->factor,
                    'quantity' => $line['quantity'],
                    'unit_price' => Decimal::round($line['unit_price'], 2),
                    'list_price' => Decimal::round($line['list_price'] ?? $line['unit_price'], 2),
                    'discount' => $row['discount'],
                    'line_total' => $row['line_total'],
                    'discount_share' => $row['discount_share'],
                    'tax_rate' => $row['tax_rate'],
                    'tax_amount' => $row['tax_amount'],
                    'net_amount' => $row['net_amount'],
                    'base_quantity' => $baseQuantity,
                    'unit_cost' => Decimal::round($variant->product->track_stock ? $variant->avg_cost : ($variant->cost_price ?? 0), 4),
                    'sort_order' => $i,
                ]);

                if ($variant->product->track_stock) {
                    $changes[$i] = new StockChange(
                        variant: $variant->id,
                        quantity: Decimal::negate($baseQuantity),
                        unitLabel: $unit->is_base ? null : $unit->unit->name,
                        unitQuantity: $unit->is_base ? null : Decimal::negate($line['quantity']),
                    );
                }
            }

            // Order lines first, then stock, then the customer, then accounts (the app-wide lock order).
            if ($order !== null) {
                $this->countDelivery($order, $lines, $units);
            }

            $movements = $this->stock->apply(array_values($changes), StockMovementType::Sale, $sale);
            foreach (array_keys($changes) as $n => $i) {
                $items[$i]->update(['unit_cost' => $movements[$n]->unit_cost]);
            }

            if (Decimal::isPositive($credit)) {
                $this->parties->post($customer, $credit, PartyEntryType::Sale, $date, $sale,
                    'Sale '.money($sale->total).(Decimal::isPositive($paid) ? ', paid '.money($paid) : '').($order ? " · {$order->number}" : ''));
            }

            foreach ($payments as $payment) {
                $sale->payments()->create([
                    'account_id' => $payment['account']->id,
                    'method' => $payment['method'],
                    'amount' => Decimal::round($payment['amount'], 2),
                    'reference_no' => filled($payment['reference_no'] ?? null) ? trim($payment['reference_no']) : null,
                ]);
                $this->accounts->post($payment['account'], $payment['amount'], AccountTransactionType::Sale, $date, $sale,
                    $customer->is_walk_in ? $payment['method']->label() : $customer->name);
            }

            return $sale;
        });
    }

    /** Adds what this sale delivers to its order's lines (in the unit ordered) and updates the order's status. */
    private function countDelivery(SalesOrder $order, array $lines, $units): void
    {
        $orderItems = SalesOrderItem::query()->where('sales_order_id', $order->id)->lockForUpdate()->get()->keyBy('id');

        foreach ($lines as $line) {
            $item = $orderItems[$line['sales_order_item_id'] ?? 0] ?? throw new InvalidArgumentException('A delivered item isn’t on the order.');
            if ((int) $item->product_unit_id !== (int) $line['product_unit_id']) {
                throw new InvalidArgumentException("{$item->item_name} is delivered in the unit it was ordered in.");
            }
            if (Decimal::cmp($line['quantity'], $item->remainingQuantity()) > 0) {
                throw new SaleRefused("Only {$this->quantityText($item->remainingQuantity(), $item->unit_label)} of {$item->item_name} is left to deliver.");
            }
            $item->delivered_quantity = Decimal::add($item->delivered_quantity, $line['quantity']);
            $item->save();
        }

        $order->refreshStatus();
    }

    private function quantityText(string $quantity, string $unit): string
    {
        return qty($quantity).' '.$unit;
    }
}
