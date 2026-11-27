<?php

namespace App\Services\Sales;

use App\Enums\AccountTransactionType;
use App\Enums\PartyEntryType;
use App\Enums\PaymentMethod;
use App\Enums\StockMovementType;
use App\Models\Account;
use App\Models\Customer;
use App\Models\ProductUnit;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Models\Shift;
use App\Services\Inventory\StockChange;
use App\Services\Inventory\StockService;
use App\Services\Money\AccountLedger;
use App\Services\Money\PartyLedger;
use App\Support\Audit;
use App\Support\Decimal;
use App\Support\DocumentNumbers;
use App\Support\Tenancy\CurrentShop;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Records goods a customer brings back (SR-):
 *  - against their invoice, each line is limited to what's left of it and is
 *    worth what was paid for it (after every discount, tax included), so the
 *    last piece back settles the line to the paisa;
 *  - without the invoice, at the price given (usually today's);
 *  - the items go back into stock at what they cost when sold;
 *  - the value is paid back from accounts, taken off the customer's account,
 *    or put towards an exchange sale (total = refunded + credited + exchanged).
 */
final class RecordSaleReturn
{
    public function __construct(
        private readonly StockService $stock,
        private readonly PartyLedger $parties,
        private readonly AccountLedger $accounts,
    ) {}

    /**
     * Returns are worked out first (value()), then recorded with how the value is settled.
     *
     * @param  list<array{sale_item_id?: ?int, product_unit_id?: ?int, quantity: string, unit_price?: ?string}>  $lines  quantities in the unit sold
     * @return array{total: string, tax: string, lines: list<array{sale_item: ?SaleItem, unit: ProductUnit, quantity: string, base_quantity: string, line_total: string, tax_amount: string, net_amount: string, unit_cost: string}>}
     */
    public function value(?Sale $sale, array $lines): array
    {
        if ($lines === []) {
            throw new InvalidArgumentException('Choose at least one item to return.');
        }

        $saleItems = $sale
            ? SaleItem::query()->where('sale_id', $sale->id)->with('returnItems.saleReturn')->get()->keyBy('id')
            : collect();
        $units = ProductUnit::query()->with(['unit', 'variant.product'])
            ->whereKey(collect($lines)->pluck('product_unit_id')->merge($saleItems->pluck('product_unit_id'))->filter()->unique())
            ->get()->keyBy('id');

        $result = [];
        $wanted = [];
        foreach ($lines as $i => $line) {
            if (! is_numeric($line['quantity']) || ! Decimal::isPositive($line['quantity'])) {
                throw new InvalidArgumentException('Enter how many of each item come back.');
            }

            $saleItem = null;
            if (! empty($line['sale_item_id'])) {
                $saleItem = $saleItems[$line['sale_item_id']] ?? throw new InvalidArgumentException('That item isn’t on the invoice.');
                $unit = $units[$saleItem->product_unit_id] ?? null;
            } else {
                $unit = $units[$line['product_unit_id'] ?? 0] ?? null;
            }
            if (! $unit) {
                throw new InvalidArgumentException('An item being returned no longer exists.');
            }

            if ($saleItem) {
                // Quantities are in the unit it was sold in.
                $base = Decimal::mul($line['quantity'], $saleItem->factor);
                if (isset($wanted[$saleItem->id])) {
                    throw new InvalidArgumentException("{$saleItem->item_name} is listed twice.");
                }
                $wanted[$saleItem->id] = $base;
                if (Decimal::cmp($base, $saleItem->returnableQuantity()) > 0) {
                    throw new ReturnExceedsSale($i, $saleItem->returnableQuantity(), $saleItem);
                }

                $previous = $saleItem->returnItems->reject(fn (SaleReturnItem $item) => $item->saleReturn->isVoided());
                $last = Decimal::cmp($wanted[$saleItem->id], $saleItem->returnableQuantity()) === 0;
                // The last piece back gets whatever is left of the line, so a line returned in parts adds up exactly.
                $lineTotal = $last
                    ? Decimal::sub($saleItem->paidAmount(), Decimal::sum($previous->pluck('line_total')))
                    : Decimal::round(Decimal::div(Decimal::mul($saleItem->paidAmount(), $base), $saleItem->base_quantity), 2);
                $tax = $last
                    ? Decimal::sub($saleItem->tax_amount, Decimal::sum($previous->pluck('tax_amount')))
                    : Decimal::round(Decimal::div(Decimal::mul($saleItem->tax_amount, $base), $saleItem->base_quantity), 2);
                $unitCost = $saleItem->unit_cost;
            } else {
                if (! isset($line['unit_price']) || ! is_numeric($line['unit_price']) || Decimal::isNegative($line['unit_price'])) {
                    throw new InvalidArgumentException('Enter the price to refund for each item returned without its invoice.');
                }
                $base = Decimal::mul($line['quantity'], $unit->factor);
                $lineTotal = Decimal::round(Decimal::mul($line['quantity'], $line['unit_price']), 2);
                $tax = '0';
                $unitCost = $unit->variant->avg_cost;
            }

            $result[] = [
                'sale_item' => $saleItem,
                'unit' => $unit,
                'quantity' => Decimal::of($line['quantity']),
                'base_quantity' => $base,
                'line_total' => Decimal::round($lineTotal, 2),
                'tax_amount' => Decimal::round($tax, 2),
                'net_amount' => Decimal::round(Decimal::sub($lineTotal, $tax), 2),
                'unit_cost' => Decimal::round($unitCost, 4),
            ];
        }

        return [
            'total' => Decimal::round(Decimal::sum(array_column($result, 'line_total')), 2),
            'tax' => Decimal::round(Decimal::sum(array_column($result, 'tax_amount')), 2),
            'lines' => $result,
        ];
    }

    /**
     * @param  list<array{sale_item_id?: ?int, product_unit_id?: ?int, quantity: string, unit_price?: ?string}>  $lines
     * @param  list<array{account: Account, method: PaymentMethod, amount: string, reference_no?: ?string}>  $refunds
     */
    public function handle(
        Customer $customer,
        array $lines,
        ?Sale $sale = null,
        array $refunds = [],
        string $credited = '0',
        string $exchanged = '0',
        ?CarbonInterface $date = null,
        ?Shift $shift = null,
        ?string $note = null,
        ?string $clientUuid = null,
    ): SaleReturn {
        $date ??= today();

        if ($sale && $sale->isVoided()) {
            throw new SaleRefused("{$sale->number} is void, so nothing can be returned against it.");
        }
        if ($sale && $sale->customer_id !== $customer->id) {
            throw new InvalidArgumentException('A return goes back to the customer on the invoice.');
        }

        return DB::transaction(function () use ($customer, $lines, $sale, $refunds, $credited, $exchanged, $date, $shift, $note, $clientUuid) {
            // The invoice's lines first (so two returns of the same piece can't both pass), then stock.
            if ($sale) {
                SaleItem::query()->where('sale_id', $sale->id)->lockForUpdate()->get();
            }
            $value = $this->value($sale, $lines);

            $refunded = '0';
            foreach ($refunds as $refund) {
                if (! Decimal::isPositive($refund['amount'])) {
                    throw new InvalidArgumentException('Each refund needs an amount above zero.');
                }
                if ($refund['method'] === PaymentMethod::Card || ! $refund['account']->is_active || ! in_array($refund['method'], $refund['account']->methods(), true)) {
                    throw new InvalidArgumentException('Refunds are paid in cash or by bank transfer.');
                }
                $refunded = Decimal::add($refunded, Decimal::round($refund['amount'], 2));
            }
            $credited = Decimal::round($credited, 2);
            $exchanged = Decimal::round($exchanged, 2);

            if (Decimal::cmp(Decimal::add(Decimal::add($refunded, $credited), $exchanged), $value['total']) !== 0) {
                throw new InvalidArgumentException('The refund doesn’t add up to the '.money($value['total']).' being returned.');
            }
            if (Decimal::isPositive($credited) && $customer->is_walk_in) {
                throw new SaleRefused('The Walk-in Customer has no account to credit; pay the refund instead.');
            }

            $return = SaleReturn::create([
                'number' => DocumentNumbers::next('sale_return'),
                'client_uuid' => $clientUuid,
                'sale_id' => $sale?->id,
                'customer_id' => $customer->id,
                'shift_id' => $shift?->id,
                'location_id' => CurrentShop::getOrFail()->defaultLocation()->id,
                'return_date' => $date->toDateString(),
                'total' => $value['total'],
                'tax' => $value['tax'],
                'refunded' => Decimal::round($refunded, 2),
                'credited' => $credited,
                'exchanged' => $exchanged,
                'items_count' => count($value['lines']),
                'note' => filled($note) ? trim($note) : null,
                'user_id' => Auth::guard('web')->id(),
            ]);

            $changes = [];
            foreach ($value['lines'] as $i => $line) {
                $unit = $line['unit'];
                $return->items()->create([
                    'sale_item_id' => $line['sale_item']?->id,
                    'variant_id' => $unit->variant_id,
                    'product_unit_id' => $unit->id,
                    'item_name' => $line['sale_item']?->item_name ?? $unit->variant->displayName(),
                    'unit_label' => $line['sale_item']?->unit_label ?? $unit->unit->name,
                    'factor' => $line['sale_item']?->factor ?? $unit->factor,
                    'quantity' => $line['quantity'],
                    'unit_price' => Decimal::round(Decimal::div($line['line_total'], $line['quantity']), 2),
                    'line_total' => $line['line_total'],
                    'tax_amount' => $line['tax_amount'],
                    'net_amount' => $line['net_amount'],
                    'base_quantity' => $line['base_quantity'],
                    'unit_cost' => $line['unit_cost'],
                    'sort_order' => $i,
                ]);

                if ($line['sale_item']) {
                    SaleItem::query()->whereKey($line['sale_item']->id)->increment('returned_quantity', $line['base_quantity']);
                }

                if ($unit->variant->product->track_stock) {
                    $changes[] = new StockChange(
                        variant: $unit->variant_id,
                        quantity: $line['base_quantity'],
                        unitCost: $line['unit_cost'],
                        unitLabel: $unit->is_base ? null : $unit->unit->name,
                        unitQuantity: $unit->is_base ? null : $line['quantity'],
                    );
                }
            }

            // Stock, then the customer, then accounts (the app-wide lock order).
            $this->stock->apply($changes, StockMovementType::SaleReturn, $return);

            if (Decimal::isPositive($credited)) {
                $this->parties->post($customer, Decimal::negate($credited), PartyEntryType::SaleReturn, $date, $return,
                    $sale ? "Return against {$sale->number}" : 'Return');
            }

            foreach ($refunds as $refund) {
                $return->refunds()->create([
                    'account_id' => $refund['account']->id,
                    'method' => $refund['method'],
                    'amount' => Decimal::round($refund['amount'], 2),
                    'reference_no' => filled($refund['reference_no'] ?? null) ? trim($refund['reference_no']) : null,
                ]);
                $this->accounts->post($refund['account'], Decimal::negate($refund['amount']), AccountTransactionType::SaleRefund, $date, $return,
                    $customer->is_walk_in ? 'Refund' : $customer->name);
            }

            Audit::record('sale_return.recorded', "{$return->number}: ".money($return->total).' returned'.($sale ? " against {$sale->number}" : ' without an invoice')
                .($customer->is_walk_in ? '' : " by {$customer->name}"), $return,
                ['total' => $return->total, 'refunded' => $return->refunded, 'credited' => $return->credited, 'exchanged' => $return->exchanged]);

            return $return;
        });
    }
}
