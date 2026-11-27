<?php

namespace App\Enums;

/** A quotation is open until it becomes an order or is cancelled; past its date it shows as expired. */
enum QuotationStatus: string
{
    case Open = 'open';
    case Converted = 'converted';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Converted => 'Ordered',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Open => 'bg-primary-subtle text-primary',
            self::Converted => 'bg-success-subtle text-success',
            self::Cancelled => 'bg-secondary-subtle text-secondary',
        };
    }
}
