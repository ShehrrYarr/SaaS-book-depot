<?php

namespace App\Services\Inventory;

use App\Models\ProductVariant;

/** One change to apply through StockService. Quantities are signed and in base units. */
final class StockChange
{
    /**
     * @param  string|null  $unitCost  cost per base unit of incoming stock (defaults to the variant's cost price)
     * @param  string|null  $unitLabel  the pack it was entered in, e.g. "Dozen", for the history
     * @param  string|null  $unitQuantity  the quantity as entered in that pack
     */
    public function __construct(
        public readonly ProductVariant|int $variant,
        public readonly string $quantity,
        public readonly ?string $unitCost = null,
        public readonly ?string $unitLabel = null,
        public readonly ?string $unitQuantity = null,
        public readonly ?string $note = null,
    ) {}

    public function variantId(): int
    {
        return $this->variant instanceof ProductVariant ? $this->variant->id : $this->variant;
    }
}
