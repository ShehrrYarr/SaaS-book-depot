<?php

namespace App\Services\Inventory;

use App\Enums\StockMovementType;
use App\Models\Location;
use App\Models\ProductVariant;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Support\Decimal;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * The only way stock changes. Every change:
 *  - runs in a transaction that locks the variant rows (in id order, so two
 *    requests can't deadlock) and their stock rows;
 *  - is refused if it would take stock below zero, unless the shop allows that;
 *  - updates the weighted-average cost when stock comes in;
 *  - writes one row to the append-only stock ledger.
 */
final class StockService
{
    /**
     * @param  list<StockChange>  $changes
     * @return list<StockMovement>
     *
     * @throws InsufficientStock
     */
    public function apply(array $changes, StockMovementType $type, ?Model $reference = null, ?Location $location = null, ?bool $allowNegative = null): array
    {
        if ($changes === []) {
            return [];
        }

        $shop = CurrentShop::getOrFail();
        $location ??= $shop->defaultLocation();
        $allowNegative ??= $shop->allowsNegativeStock();
        $userId = Auth::guard('web')->id();

        return DB::transaction(function () use ($changes, $type, $reference, $location, $allowNegative, $userId) {
            $ids = collect($changes)->map(fn (StockChange $change) => $change->variantId())->unique()->sort()->values();

            $variants = ProductVariant::query()->with('product')
                ->whereKey($ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            if ($variants->count() !== $ids->count()) {
                throw new LogicException('Some of the items to move no longer exist.');
            }

            // Each variant's stock row at this location (created on first use), locked.
            $existing = StockLevel::query()->where('location_id', $location->id)->whereIn('variant_id', $ids)->pluck('variant_id');
            foreach ($ids->diff($existing) as $variantId) {
                StockLevel::create(['location_id' => $location->id, 'variant_id' => $variantId, 'quantity' => 0]);
            }
            $levels = StockLevel::query()->where('location_id', $location->id)->whereIn('variant_id', $ids)
                ->lockForUpdate()->get()->keyBy('variant_id');

            // Stock across all locations: the average cost is shop-wide.
            $totals = StockLevel::query()->whereIn('variant_id', $ids)
                ->selectRaw('variant_id, SUM(quantity) AS total')->groupBy('variant_id')
                ->pluck('total', 'variant_id')->map(fn ($total) => (string) $total)->all();

            $movements = [];

            foreach ($changes as $change) {
                $variant = $variants[$change->variantId()];
                $level = $levels[$variant->id];
                $quantity = Decimal::of($change->quantity);

                if (! $variant->product->track_stock) {
                    throw new LogicException("{$variant->product->name} doesn’t track stock.");
                }

                if (Decimal::isZero($quantity)) {
                    continue;
                }

                $balance = Decimal::add($level->quantity, $quantity);

                if (Decimal::isNegative($quantity) && Decimal::isNegative($balance) && ! $allowNegative) {
                    throw new InsufficientStock($variant, (string) $level->quantity, Decimal::abs($quantity));
                }

                $total = $totals[$variant->id] ?? '0';

                if (Decimal::isPositive($quantity)) {
                    $unitCost = Decimal::of($change->unitCost ?? $variant->cost_price ?? $variant->avg_cost);
                    $variant->avg_cost = Decimal::isPositive($total)
                        ? Decimal::round(Decimal::div(
                            Decimal::add(Decimal::mul($total, $variant->avg_cost), Decimal::mul($quantity, $unitCost)),
                            Decimal::add($total, $quantity),
                        ), 4)
                        : Decimal::round($unitCost, 4);
                    $variant->save();
                } elseif ($change->atCost && $change->unitCost !== null) {
                    // Leaves at a known cost (a return to the supplier at what it
                    // was bought for): what remains carries the rest of the value.
                    $unitCost = Decimal::of($change->unitCost);
                    $remaining = Decimal::add($total, $quantity);
                    if (Decimal::isPositive($remaining)) {
                        $average = Decimal::div(
                            Decimal::sub(Decimal::mul($total, $variant->avg_cost), Decimal::mul(Decimal::abs($quantity), $unitCost)),
                            $remaining,
                        );
                        $variant->avg_cost = Decimal::isNegative($average) ? '0' : Decimal::round($average, 4);
                        $variant->save();
                    }
                } else {
                    // Stock going out is valued at the current average cost.
                    $unitCost = Decimal::of($variant->avg_cost);
                }

                $level->quantity = $balance;
                $level->save();
                $totals[$variant->id] = Decimal::add($total, $quantity);

                $movements[] = StockMovement::create([
                    'location_id' => $location->id,
                    'variant_id' => $variant->id,
                    'type' => $type,
                    'quantity' => $quantity,
                    'balance_after' => $balance,
                    'unit_cost' => Decimal::round($unitCost, 4),
                    'unit_label' => $change->unitLabel,
                    'unit_quantity' => $change->unitQuantity,
                    'reference_type' => $reference?->getMorphClass(),
                    'reference_id' => $reference?->getKey(),
                    'note' => $change->note,
                    'user_id' => $userId,
                ]);
            }

            return $movements;
        });
    }

    /** Stock on hand of the given variants across all locations: [variant_id => quantity]. */
    public function onHand(iterable $variantIds): array
    {
        return StockLevel::query()->whereIn('variant_id', collect($variantIds))
            ->selectRaw('variant_id, SUM(quantity) AS total')->groupBy('variant_id')
            ->pluck('total', 'variant_id')->map(fn ($total) => (string) $total)->all();
    }
}
