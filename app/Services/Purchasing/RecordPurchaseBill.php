<?php

namespace App\Services\Purchasing;

use App\Enums\PartyEntryType;
use App\Enums\PaymentMethod;
use App\Enums\StockMovementType;
use App\Models\Account;
use App\Models\ProductUnit;
use App\Models\ProductVariant;
use App\Models\PurchaseBill;
use App\Models\Supplier;
use App\Services\Inventory\StockChange;
use App\Services\Inventory\StockService;
use App\Services\Money\PartyLedger;
use App\Services\Money\RecordPayment;
use App\Support\Audit;
use App\Support\Decimal;
use App\Support\DocumentNumbers;
use App\Support\Tenancy\CurrentShop;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Records stock bought from a supplier as one numbered bill (PB-):
 *  - each line goes into stock at its landed cost: its share of the bill
 *    after the bill discount and other charges (freight, loading…), which
 *    feeds the weighted-average cost;
 *  - the bill total goes on the supplier's account;
 *  - anything paid at once is recorded as a payment against the bill.
 */
final class RecordPurchaseBill
{
    public function __construct(
        private readonly StockService $stock,
        private readonly PartyLedger $parties,
        private readonly RecordPayment $payments,
    ) {}

    /**
     * Line quantities and costs are per the unit bought (a piece, a dozen…).
     *
     * @param  list<array{product_unit_id: int, quantity: string, unit_cost: string, discount_percent?: ?string}>  $lines
     * @param  array{amount: string, account: Account, method: PaymentMethod, reference_no?: ?string}|null  $payment
     */
    public function handle(
        Supplier $supplier,
        CarbonInterface $billDate,
        array $lines,
        ?string $supplierInvoiceNo = null,
        string $discount = '0',
        string $otherCharges = '0',
        ?array $payment = null,
        bool $updateCostPrices = true,
        ?string $note = null,
    ): PurchaseBill {
        if ($lines === []) {
            throw new InvalidArgumentException('A bill needs at least one item.');
        }
        if ($billDate->isAfter(today())) {
            throw new InvalidArgumentException('A bill can’t be dated in the future.');
        }

        $priced = PurchaseMath::bill($lines, $discount, $otherCharges);

        if (Decimal::isNegative($priced['total'])) {
            throw new InvalidArgumentException('The discount is more than the bill.');
        }
        if ($payment !== null && Decimal::cmp($payment['amount'], $priced['total']) > 0) {
            throw new InvalidArgumentException('The amount paid is more than the bill.');
        }

        return DB::transaction(function () use ($supplier, $billDate, $lines, $supplierInvoiceNo, $priced, $payment, $updateCostPrices, $note) {
            $units = ProductUnit::query()->with(['unit', 'variant.product'])
                ->whereKey(collect($lines)->pluck('product_unit_id'))->get()->keyBy('id');

            $bill = PurchaseBill::create([
                'number' => DocumentNumbers::next('purchase_bill'),
                'supplier_id' => $supplier->id,
                'location_id' => CurrentShop::getOrFail()->defaultLocation()->id,
                'supplier_invoice_no' => filled($supplierInvoiceNo) ? trim($supplierInvoiceNo) : null,
                'bill_date' => $billDate->toDateString(),
                'subtotal' => $priced['subtotal'],
                'discount' => $priced['discount'],
                'other_charges' => $priced['other_charges'],
                'total' => $priced['total'],
                'items_count' => count($lines),
                'note' => filled($note) ? trim($note) : null,
                'user_id' => Auth::guard('web')->id(),
            ]);

            $changes = [];
            foreach ($lines as $i => $line) {
                $unit = $units[$line['product_unit_id']] ?? throw new InvalidArgumentException('An item on the bill no longer exists.');
                if (! $unit->variant->product->track_stock) {
                    throw new InvalidArgumentException("{$unit->variant->product->name} doesn’t track stock, so it can’t be bought on a bill. Record it as an expense.");
                }

                $math = $priced['lines'][$i];
                $baseQuantity = Decimal::mul($line['quantity'], $unit->factor);
                $landed = Decimal::div($math['landed_total'], $baseQuantity);

                $bill->items()->create([
                    'variant_id' => $unit->variant_id,
                    'product_unit_id' => $unit->id,
                    'unit_label' => $unit->unit->name,
                    'factor' => $unit->factor,
                    'quantity' => $line['quantity'],
                    'unit_cost' => Decimal::round($line['unit_cost'], 2),
                    'discount_percent' => Decimal::round($line['discount_percent'] ?? '0', 2),
                    'line_total' => $math['line_total'],
                    'base_quantity' => $baseQuantity,
                    'landed_cost' => Decimal::round($landed, 4),
                    'sort_order' => $i,
                ]);

                $changes[] = new StockChange(
                    variant: $unit->variant_id,
                    quantity: $baseQuantity,
                    unitCost: $landed,
                    unitLabel: $unit->is_base ? null : $unit->unit->name,
                    unitQuantity: $unit->is_base ? null : Decimal::of($line['quantity']),
                );
            }

            // Stock, then the supplier, then the account (the app-wide lock order).
            $this->stock->apply($changes, StockMovementType::Purchase, $bill);

            if ($updateCostPrices) {
                foreach ($bill->items as $item) {
                    ProductVariant::query()->whereKey($item->variant_id)->update(['cost_price' => $item->landed_cost]);
                }
            }

            $this->parties->post($supplier, $bill->total, PartyEntryType::Purchase, $billDate, $bill,
                $bill->supplier_invoice_no ? "Their bill {$bill->supplier_invoice_no}" : null);

            if ($payment !== null && Decimal::isPositive($payment['amount'])) {
                $this->payments->handle($supplier, $supplier->settlementDirection(), $payment['account'], $payment['method'],
                    $payment['amount'], $billDate, referenceNo: $payment['reference_no'] ?? null, document: $bill);
            }

            Audit::record('purchase.recorded', "{$bill->number}: ".money($bill->total)." from {$supplier->name}, {$bill->items_count} item(s)", $bill,
                ['total' => $bill->total, 'supplier_id' => $supplier->id]);

            return $bill;
        });
    }
}
