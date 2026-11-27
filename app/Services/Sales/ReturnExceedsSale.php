<?php

namespace App\Services\Sales;

use App\Models\SaleItem;
use App\Support\Decimal;

/** More of an invoice line is being returned than is left of it. */
final class ReturnExceedsSale extends SaleRefused
{
    public function __construct(
        public readonly int $lineIndex,
        public readonly string $returnable,
        public readonly SaleItem $saleItem,
    ) {
        parent::__construct('Only '.qty(Decimal::div($returnable, $saleItem->factor))." {$saleItem->unit_label} of {$saleItem->item_name} is left on the invoice to return.");
    }
}
