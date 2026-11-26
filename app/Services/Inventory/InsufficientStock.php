<?php

namespace App\Services\Inventory;

use App\Models\ProductVariant;
use RuntimeException;

/** Thrown when a change would take stock below zero and the shop doesn't allow negative stock. */
final class InsufficientStock extends RuntimeException
{
    public function __construct(
        public readonly ProductVariant $variant,
        public readonly string $available,
        public readonly string $requested,
    ) {
        parent::__construct(sprintf(
            'Not enough stock of %s: %s in stock, %s needed.',
            $variant->displayName(), qty($available), qty($requested),
        ));
    }
}
