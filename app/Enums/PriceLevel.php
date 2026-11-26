<?php

namespace App\Enums;

/**
 * The three price lists. Every sellable unit has a Retail price; Wholesale
 * and School are optional and fall back to Retail when blank. Customers and
 * schools are assigned a level in Phase 3, and the POS applies it.
 */
enum PriceLevel: string
{
    case Retail = 'retail';
    case Wholesale = 'wholesale';
    case School = 'school';

    public function label(): string
    {
        return match ($this) {
            self::Retail => 'Retail',
            self::Wholesale => 'Wholesale',
            self::School => 'School',
        };
    }

    /** The product_units column holding this level's price. */
    public function column(): string
    {
        return $this->value.'_price';
    }
}
