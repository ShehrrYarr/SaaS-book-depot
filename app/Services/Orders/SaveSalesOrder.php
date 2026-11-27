<?php

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Enums\QuotationStatus;
use App\Models\Customer;
use App\Models\Quotation;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Services\Sales\SaleRefused;
use App\Support\Audit;
use App\Support\Decimal;
use App\Support\DocumentNumbers;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Creates or edits a sales order (SO-), or makes one from a quotation.
 * While it's open or partly delivered its lines can change, but a line can't
 * drop below what's been delivered, change unit once delivered, or be
 * removed after a delivery. Prices agreed here are what deliveries charge.
 */
final class SaveSalesOrder
{
    /** @param  list<array{id?: ?int, product_unit_id: int, quantity: string, unit_price: string, discount_percent?: ?string}>  $lines */
    public function handle(?SalesOrder $order, Customer $customer, CarbonInterface $date, ?CarbonInterface $deliveryDate, array $lines, ?string $taxRate = null, ?string $note = null, ?Quotation $quotation = null): SalesOrder
    {
        if ($customer->is_walk_in) {
            throw new InvalidArgumentException('Choose the customer or school the order is for.');
        }
        if ($order && $order->isClosed()) {
            throw new SaleRefused("{$order->number} is {$order->status->label()} and can’t be changed.");
        }

        $built = DocumentLines::build($lines, $taxRate);

        return DB::transaction(function () use ($order, $customer, $date, $deliveryDate, $lines, $built, $taxRate, $note, $quotation) {
            $values = [
                'customer_id' => $customer->id,
                'order_date' => $date->toDateString(),
                'delivery_date' => $deliveryDate?->toDateString(),
                'price_level' => $customer->price_level,
                'tax_rate' => $taxRate !== null && $taxRate !== '' ? $taxRate : null,
                'tax_inclusive' => $built['inclusive'],
                'subtotal' => $built['subtotal'],
                'discount' => $built['discount'],
                'tax' => $built['tax'],
                'total' => $built['total'],
                'items_count' => count($built['rows']),
                'note' => filled($note) ? trim($note) : null,
            ];

            if (! $order) {
                $order = SalesOrder::create($values + [
                    'number' => DocumentNumbers::next('sales_order'),
                    'quotation_id' => $quotation?->id,
                    'status' => OrderStatus::Open,
                    'user_id' => Auth::guard('web')->id(),
                ]);
                $order->items()->createMany($built['rows']);

                if ($quotation) {
                    $quotation->update(['status' => QuotationStatus::Converted]);
                }
                Audit::record('order.created', "{$order->number} for {$customer->name}: ".money($order->total).($quotation ? " (from {$quotation->number})" : ''), $order);

                return $order;
            }

            // The order before its lines, as when delivering.
            SalesOrder::query()->whereKey($order->id)->lockForUpdate()->first();
            $existing = SalesOrderItem::query()->where('sales_order_id', $order->id)->lockForUpdate()->get()->keyBy('id');
            $delivered = $existing->filter(fn (SalesOrderItem $item) => Decimal::isPositive($item->delivered_quantity));
            if ($delivered->isNotEmpty() && $customer->id !== $order->customer_id) {
                throw new SaleRefused('Some of the order has been delivered, so its customer can’t change.');
            }

            $kept = [];
            foreach ($built['rows'] as $i => $row) {
                $item = $existing[$lines[$i]['id'] ?? 0] ?? null;
                if ($item) {
                    if (Decimal::isPositive($item->delivered_quantity)) {
                        if ((int) $item->product_unit_id !== (int) $row['product_unit_id']) {
                            throw new SaleRefused("{$item->item_name} has been delivered in {$item->unit_label}s, so its unit can’t change.");
                        }
                        if (Decimal::cmp($row['quantity'], $item->delivered_quantity) < 0) {
                            throw new SaleRefused(qty($item->delivered_quantity)." {$item->unit_label} of {$item->item_name} has been delivered already; order at least that.");
                        }
                    }
                    $item->update($row);
                    $kept[] = $item->id;
                } else {
                    $kept[] = $order->items()->create($row)->id;
                }
            }

            foreach ($existing->except($kept) as $item) {
                if (Decimal::isPositive($item->delivered_quantity)) {
                    throw new SaleRefused("{$item->item_name} has been delivered, so it can’t be taken off the order.");
                }
                $item->delete();
            }

            $order->update($values);
            $order->refreshStatus();

            return $order;
        });
    }

    public function cancel(SalesOrder $order, string $reason): void
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new InvalidArgumentException('Give a reason for cancelling.');
        }
        if ($order->isClosed()) {
            throw new SaleRefused("{$order->number} is already {$order->status->label()}.");
        }

        $order->forceFill([
            'status' => OrderStatus::Cancelled,
            'cancelled_at' => now(),
            'cancelled_by' => Auth::guard('web')->id(),
            'cancel_reason' => mb_substr($reason, 0, 255),
        ])->save();

        Audit::record('order.cancelled', "Cancelled {$order->number}: {$reason}", $order, ['reason' => $reason]);
    }
}
