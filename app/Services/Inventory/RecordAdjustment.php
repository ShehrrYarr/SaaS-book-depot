<?php

namespace App\Services\Inventory;

use App\Enums\AdjustmentReason;
use App\Models\ProductUnit;
use App\Models\StockAdjustment;
use App\Support\Audit;
use App\Support\Decimal;
use App\Support\DocumentNumbers;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Records a manual stock adjustment or write-off as one numbered document. */
final class RecordAdjustment
{
    public function __construct(private readonly StockService $stock) {}

    /**
     * Line quantities are positive and in the chosen unit (a pack or the
     * base unit); a line's unit_cost is per that unit.
     *
     * @param  'in'|'out'  $direction
     * @param  list<array{product_unit_id: int, quantity: string, unit_cost?: ?string, note?: ?string}>  $lines
     *
     * @throws InsufficientStock
     */
    public function handle(string $direction, AdjustmentReason $reason, array $lines, ?string $note = null): StockAdjustment
    {
        if (! $reason->allows($direction)) {
            throw new InvalidArgumentException("“{$reason->label()}” can’t be used to ".($direction === AdjustmentReason::IN ? 'add' : 'remove').' stock.');
        }

        if ($lines === []) {
            throw new InvalidArgumentException('An adjustment needs at least one item.');
        }

        return DB::transaction(function () use ($direction, $reason, $lines, $note) {
            $shop = CurrentShop::getOrFail();

            $adjustment = StockAdjustment::create([
                'location_id' => $shop->defaultLocation()->id,
                'number' => DocumentNumbers::next('stock_adjustment'),
                'direction' => $direction,
                'reason' => $reason,
                'note' => filled($note) ? trim($note) : null,
                'user_id' => Auth::guard('web')->id(),
            ]);

            $units = ProductUnit::query()->with('unit')
                ->whereKey(collect($lines)->pluck('product_unit_id'))->get()->keyBy('id');

            $changes = [];
            foreach ($lines as $line) {
                $unit = $units[$line['product_unit_id']] ?? throw new InvalidArgumentException('An item in the adjustment no longer exists.');
                $baseQuantity = Decimal::mul($line['quantity'], $unit->factor);
                $costPerBase = filled($line['unit_cost'] ?? null) ? Decimal::div($line['unit_cost'], $unit->factor) : null;

                $changes[] = new StockChange(
                    variant: $unit->variant_id,
                    quantity: $direction === AdjustmentReason::IN ? $baseQuantity : Decimal::negate($baseQuantity),
                    unitCost: $costPerBase,
                    unitLabel: $unit->is_base ? null : $unit->unit->name,
                    unitQuantity: $unit->is_base ? null : Decimal::of($line['quantity']),
                    note: filled($line['note'] ?? null) ? trim($line['note']) : null,
                );
            }

            $movements = $this->stock->apply($changes, $reason->movementType(), $adjustment);

            $adjustment->update([
                'items_count' => count($movements),
                'total_cost' => Decimal::round(Decimal::sum(array_map(
                    fn ($movement) => Decimal::abs(Decimal::mul($movement->quantity, $movement->unit_cost)),
                    $movements,
                )), 2),
            ]);

            Audit::record(
                $reason->isWriteOff() ? 'stock.written_off' : 'stock.adjusted',
                "{$adjustment->number}: {$adjustment->title()} ({$reason->label()}), ".count($movements).' item(s)',
                $adjustment,
                ['direction' => $direction, 'reason' => $reason->value, 'total_cost' => $adjustment->total_cost],
            );

            return $adjustment;
        });
    }
}
