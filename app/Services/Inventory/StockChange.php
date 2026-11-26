<?php

namespace App\Services\Inventory;

use App\Models\ProductVariant;

/** One change to apply through StockService. Quantities are signed and in base units. */
final class StockChange
{
    /**
     * @param  string|null  $unitCost  cost per base unit: for incoming stock (defaults to the variant's cost price),
     *                                 or for outgoing stock when $atCost is set
     * @param  string|null  $unitLabel  the pack it was entered in, e.g. "Dozen", for the history
     * @param  string|null  $unitQuantity  the quantity as entered in that pack
     * @param  bool  $atCost  outgoing stock leaves at $unitCost instead of the average cost, and the
     *                        average of what remains is adjusted (returns to a supplier, voided purchases)
     */
    public function __construct(
        public readonly ProductVariant|int $variant,
        public readonly string $quantity,
        public readonly ?string $unitCost = null,
        public readonly ?string $unitLabel = null,
        public readonly ?string $unitQuantity = null,
        public readonly ?string $note = null,
        public readonly bool $atCost = false,
    ) {}

    public function variantId(): int
    {
        return $this->variant instanceof ProductVariant ? $this->variant->id : $this->variant;
    }
}
