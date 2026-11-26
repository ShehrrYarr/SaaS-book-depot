<?php

namespace App\Services\Purchasing;

use App\Enums\PartyEntryType;
use App\Enums\PaymentMethod;
use App\Enums\StockMovementType;
use App\Models\Account;
use App\Models\Payment;
use App\Models\ProductUnit;
use App\Models\PurchaseBill;
use App\Models\PurchaseBillItem;
use App\Models\PurchaseReturn;
use App\Models\Supplier;
use App\Services\Inventory\InsufficientStock;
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
 * Records stock sent back to a supplier as one numbered return (PR-). The
 * items leave stock at the cost they're returned at, the total comes off
 * what the shop owes the supplier, and a refund received at once is
 * recorded as a payment from them.
 *
 * A return can be against one bill (then each line is limited to what's left
 * of it on that bill) or free-standing, e.g. unsold books from many bills
 * going back at the end of the season.
 */
final class RecordPurchaseReturn
{
    public function __construct(
        private readonly StockService $stock,
        private readonly PartyLedger $parties,
        private readonly RecordPayment $payments,
    ) {}

    /**
     * @param  list<array{product_unit_id: int, quantity: string, unit_cost: string, bill_item_id?: ?int}>  $lines  per the unit returned
     * @param  array{amount: string, account: Account, method: PaymentMethod, reference_no?: ?string}|null  $refund
     *
     * @throws InsufficientStock
     */
    public function handle(
        Supplier $supplier,
        CarbonInterface $returnDate,
        array $lines,
        ?PurchaseBill $bill = null,
        ?array $refund = null,
        ?string $note = null,
    ): PurchaseReturn {
        if ($lines === []) {
            throw new InvalidArgumentException('A return needs at least one item.');
        }
        if ($returnDate->isAfter(today())) {
            throw new InvalidArgumentException('A return can’t be dated in the future.');
        }
        if ($bill && ($bill->supplier_id !== $supplier->id || $bill->isVoided())) {
            throw new InvalidArgumentException('That bill isn’t an active bill from this supplier.');
        }

        $total = Decimal::round(Decimal::sum(array_map(fn ($line) => Decimal::round(Decimal::mul($line['quantity'], $line['unit_cost']), 2), $lines)), 2);
        if ($refund !== null && Decimal::cmp($refund['amount'], $total) > 0) {
            throw new InvalidArgumentException('The refund is more than the return is worth.');
        }

        return DB::transaction(function () use ($supplier, $returnDate, $lines, $bill, $refund, $note, $total) {
            $units = ProductUnit::query()->with(['unit', 'variant.product'])
                ->whereKey(collect($lines)->pluck('product_unit_id'))->get()->keyBy('id');

            // Lines against the bill: lock its items and check what's left to return.
            $billItems = collect();
            if ($bill) {
                $billItems = PurchaseBillItem::query()->where('purchase_bill_id', $bill->id)->lockForUpdate()->get()->keyBy('id');
            }

            $return = PurchaseReturn::create([
                'number' => DocumentNumbers::next('purchase_return'),
                'supplier_id' => $supplier->id,
                'purchase_bill_id' => $bill?->id,
                'location_id' => CurrentShop::getOrFail()->defaultLocation()->id,
                'return_date' => $returnDate->toDateString(),
                'total' => $total,
                'items_count' => count($lines),
                'note' => filled($note) ? trim($note) : null,
                'user_id' => Auth::guard('web')->id(),
            ]);

            $changes = [];
            $claimed = [];
            foreach ($lines as $i => $line) {
                $unit = $units[$line['product_unit_id']] ?? throw new InvalidArgumentException('An item on the return no longer exists.');
                $baseQuantity = Decimal::mul($line['quantity'], $unit->factor);
                $billItemId = $line['bill_item_id'] ?? null;

                if ($bill) {
                    $billItem = $billItemId ? $billItems->get($billItemId) : null;
                    if (! $billItem || $billItem->variant_id !== $unit->variant_id) {
                        throw new InvalidArgumentException("{$unit->variant->product->name} isn’t on {$bill->number}.");
                    }
                    $claimed[$billItem->id] = Decimal::add($claimed[$billItem->id] ?? '0', $baseQuantity);
                    if (Decimal::cmp($claimed[$billItem->id], $billItem->returnableQuantity()) > 0) {
                        throw new ReturnExceedsBill($i, $billItem->returnableQuantity());
                    }
                }

                $return->items()->create([
                    'purchase_bill_item_id' => $bill ? $billItemId : null,
                    'variant_id' => $unit->variant_id,
                    'product_unit_id' => $unit->id,
                    'unit_label' => $unit->unit->name,
                    'factor' => $unit->factor,
                    'quantity' => $line['quantity'],
                    'unit_cost' => Decimal::round($line['unit_cost'], 2),
                    'line_total' => Decimal::round(Decimal::mul($line['quantity'], $line['unit_cost']), 2),
                    'base_quantity' => $baseQuantity,
                    'sort_order' => $i,
                ]);

                $changes[] = new StockChange(
                    variant: $unit->variant_id,
                    quantity: Decimal::negate($baseQuantity),
                    unitCost: Decimal::div($line['unit_cost'], $unit->factor),
                    unitLabel: $unit->is_base ? null : $unit->unit->name,
                    unitQuantity: $unit->is_base ? null : Decimal::negate($line['quantity']),
                    atCost: true,
                );
            }

            foreach ($claimed as $billItemId => $quantity) {
                PurchaseBillItem::query()->whereKey($billItemId)->increment('returned_quantity', $quantity);
            }

            // Stock, then the supplier, then the account (the app-wide lock order).
            $this->stock->apply($changes, StockMovementType::PurchaseReturn, $return);

            $this->parties->post($supplier, Decimal::negate($total), PartyEntryType::PurchaseReturn, $returnDate, $return,
                $bill ? "Against {$bill->number}" : null);

            if ($refund !== null && Decimal::isPositive($refund['amount'])) {
                $this->payments->handle($supplier, Payment::IN, $refund['account'], $refund['method'], $refund['amount'], $returnDate,
                    referenceNo: $refund['reference_no'] ?? null, document: $return);
            }

            Audit::record('purchase_return.recorded', "{$return->number}: ".money($total)." returned to {$supplier->name}", $return,
                ['total' => $total, 'supplier_id' => $supplier->id, 'bill_id' => $bill?->id]);

            return $return;
        });
    }
}
