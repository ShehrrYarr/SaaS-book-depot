<?php

namespace App\Enums;

/** What caused a row in a customer's or supplier's account (party_ledger_entries.type). */
enum PartyEntryType: string
{
    case Opening = 'opening';
    case Sale = 'sale';
    case SaleReturn = 'sale_return';
    case Purchase = 'purchase';
    case PurchaseReturn = 'purchase_return';
    case Payment = 'payment';
    case Refund = 'refund';
    case Discount = 'discount';

    public function label(bool $supplier = false): string
    {
        return match ($this) {
            self::Opening => 'Opening balance',
            self::Sale => 'Sale',
            self::SaleReturn => 'Return',
            self::Purchase => 'Purchase bill',
            self::PurchaseReturn => 'Returned to supplier',
            self::Payment => $supplier ? 'Payment made' : 'Payment received',
            self::Refund => $supplier ? 'Refund received' : 'Refund paid',
            self::Discount => $supplier ? 'Discount received' : 'Discount given',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Opening => 'bg-info-subtle text-info',
            self::Sale, self::Purchase => 'bg-primary-subtle text-primary',
            self::SaleReturn, self::PurchaseReturn => 'bg-warning-subtle text-warning',
            self::Payment => 'bg-success-subtle text-success',
            self::Refund, self::Discount => 'bg-secondary-subtle text-secondary',
        };
    }
}
