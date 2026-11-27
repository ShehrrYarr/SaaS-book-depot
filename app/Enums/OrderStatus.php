<?php

namespace App\Enums;

/** Where a sales order stands: nothing delivered, some, all, or the rest cancelled. */
enum OrderStatus: string
{
    case Open = 'open';
    case Partial = 'partial';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Partial => 'Partly delivered',
            self::Completed => 'Delivered',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Open => 'bg-primary-subtle text-primary',
            self::Partial => 'bg-warning-subtle text-warning',
            self::Completed => 'bg-success-subtle text-success',
            self::Cancelled => 'bg-secondary-subtle text-secondary',
        };
    }

    public function isClosed(): bool
    {
        return $this === self::Completed || $this === self::Cancelled;
    }
}
