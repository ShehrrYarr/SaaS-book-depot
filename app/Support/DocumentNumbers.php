<?php

namespace App\Support;

use App\Support\Tenancy\CurrentShop;
use InvalidArgumentException;

/**
 * Document numbers per shop: one continuous, gap-free sequence per kind of
 * document (see Sequence). Prefixes are the defaults below; a shop's
 * settings can override them (numbering.<kind>), which Phase 4's Print &
 * Invoice Settings page exposes.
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
