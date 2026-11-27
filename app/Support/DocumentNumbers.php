<?php

namespace App\Support;

use App\Support\Tenancy\CurrentShop;
use InvalidArgumentException;

/**
 * Document numbers per shop: one continuous, gap-free sequence per kind of
 * document (see Sequence). Prefixes are the defaults below; a shop's
 * settings can override them (numbering.<kind>), set on the Print & invoice
 * settings page. A new prefix applies from the next number; the count goes on.
 */
final class DocumentNumbers
{
    public const PREFIXES = [
        'stock_adjustment' => 'ADJ-',
        'purchase_bill' => 'PB-',
        'purchase_return' => 'PR-',
        'receipt' => 'RCT-',
        'payment' => 'PAY-',
        'transfer' => 'TRF-',
        'expense' => 'EXP-',
        'sale' => 'INV-',
        'sale_return' => 'SR-',
        'quotation' => 'QT-',
        'sales_order' => 'SO-',
    ];

    /** Names for the numbering settings, in the order shown. */
    public const LABELS = [
        'sale' => 'Sales invoices',
        'sale_return' => 'Customer returns',
        'quotation' => 'Quotations',
        'sales_order' => 'Sales orders',
        'receipt' => 'Payments received',
        'payment' => 'Payments made',
        'purchase_bill' => 'Purchase bills',
        'purchase_return' => 'Returns to suppliers',
        'stock_adjustment' => 'Stock adjustments',
        'transfer' => 'Transfers',
        'expense' => 'Expenses',
    ];

    public static function next(string $kind): string
    {
        return Sequence::nextNumber($kind, self::prefix($kind));
    }

    public static function prefix(string $kind): string
    {
        if (! array_key_exists($kind, self::PREFIXES)) {
            throw new InvalidArgumentException("Unknown document kind: {$kind}");
        }

        return (string) (CurrentShop::get()?->setting("numbering.{$kind}") ?: self::PREFIXES[$kind]);
    }
}
