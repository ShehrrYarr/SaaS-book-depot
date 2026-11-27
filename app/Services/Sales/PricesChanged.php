<?php

namespace App\Services\Sales;

/** Prices changed since the items went into the till's cart (someone edited the product). */
final class PricesChanged extends SaleRefused
{
    /** @param  array<int, string>  $prices  product_unit_id => today's price at the customer's level */
    public function __construct(public readonly array $prices)
    {
        parent::__construct('Some prices have changed since these items were added. The cart now shows today’s prices: check the total and take payment again.');
    }
}
