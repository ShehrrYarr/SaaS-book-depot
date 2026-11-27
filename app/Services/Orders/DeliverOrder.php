<?php

namespace App\Services\Orders;

use App\Enums\PaymentMethod;
use App\Models\Account;
use App\Models\Sale;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Services\Sales\RecordSale;
use App\Services\Sales\SaleMath;
use App\Services\Sales\SaleRefused;
use App\Support\Audit;
use App\Support\Decimal;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Delivers part (or all) of a sales order: one sale (INV-) for what goes
 * out, at the order's prices and discounts. Stock leaves, and what isn't
 * paid on delivery goes on the customer's account, where any advance paid
 * against the order already sits.
 */
final class DeliverOrder
{
    public function __construct(private readonly RecordSale $sales) {}

    /**
     * @param  array<int, string>  $quantities  sales_order_item_id => quantity to deliver now (in the unit ordered)
     * @param  array{amount: string, account: Account, method: PaymentMethod, reference_no?: ?string}|null  $payment
     */
    public function handle(SalesOrder $order, array $quantities, CarbonInterface $date, ?array $payment = null, ?string $note = null): Sale
    {
        return DB::transaction(function () use ($order, $quantities, $date, $payment, $note) {
            // The order first, so two deliveries can't both take the last of a line.
            $locked = SalesOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->isClosed()) {
                throw new SaleRefused("{$locked->number} is {$locked->status->label()}.");
            }
            $items = SalesOrderItem::query()->where('sales_order_id', $locked->id)->get()->keyBy('id');

            $lines = [];
            foreach ($quantities as $itemId => $quantity) {
                if (trim((string) $quantity) === '' || (is_numeric($quantity) && Decimal::isZero($quantity))) {
                    continue;
                }
                $item = $items[$itemId] ?? throw new InvalidArgumentException('An item isn’t on the order.');
                if (! is_numeric($quantity) || Decimal::isNegative($quantity)) {
                    throw new InvalidArgumentException("Check the quantity of {$item->item_name}.");
                }
                if (! $item->product_unit_id) {
                    throw new SaleRefused("{$item->item_name}’s unit no longer exists; take it off the order.");
                }
                $gross = Decimal::round(Decimal::mul($quantity, $item->unit_price), 2);

                $lines[] = [
                    'product_unit_id' => $item->product_unit_id,
                    'quantity' => Decimal::trim(Decimal::round($quantity, 3)),
                    'unit_price' => $item->unit_price,
                    'list_price' => $item->unit_price,
                    'discount' => SaleMath::discountFrom(Decimal::trim($item->discount_percent).'%', $gross),
                    'tax_rate' => (string) $item->tax_rate,
                    'sales_order_item_id' => $item->id,
                ];
            }

            if ($lines === []) {
                throw new InvalidArgumentException('Enter how many of at least one item go out now.');
            }

            $payments = $payment && Decimal::isPositive($payment['amount']) ? [$payment] : [];
            $sale = $this->sales->handle(
                $locked->customer()->firstOrFail(), $lines, '0', $locked->tax_rate !== null ? (string) $locked->tax_rate : null,
                payments: $payments, date: $date, order: $locked, note: $note,
            );

            Audit::record('order.delivered', "{$sale->number}: delivered ".money($sale->total)." against {$locked->number}", $sale, ['sales_order_id' => $locked->id]);

            $order->setRawAttributes($locked->fresh()->getAttributes(), true);

            return $sale;
        });
    }
}
