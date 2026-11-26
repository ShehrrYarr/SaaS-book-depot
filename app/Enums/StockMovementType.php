<?php

namespace App\Enums;

/** What caused a row in the stock ledger (stock_movements.type). */
enum StockMovementType: string
{
    case Opening = 'opening';
    case Adjustment = 'adjustment';
    case WriteOff = 'write_off';
    case Purchase = 'purchase';
    case PurchaseReturn = 'purchase_return';
    case Sale = 'sale';
    case SaleReturn = 'sale_return';

    public function label(): string
    {
        return match ($this) {
            self::Opening => 'Opening stock',
            self::Adjustment => 'Adjustment',
            self::WriteOff => 'Write-off',
            self::Purchase => 'Purchase',
            self::PurchaseReturn => 'Return to supplier',
            self::Sale => 'Sale',
            self::SaleReturn => 'Customer return',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Opening => 'bg-info-subtle text-info',
            self::Adjustment => 'bg-secondary-subtle text-secondary',
            self::WriteOff => 'bg-danger-subtle text-danger',
            self::Purchase, self::SaleReturn => 'bg-success-subtle text-success',
            self::PurchaseReturn, self::Sale => 'bg-primary-subtle text-primary',
        };
    }
}
