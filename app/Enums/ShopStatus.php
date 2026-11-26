<?php

namespace App\Enums;

enum ShopStatus: string
{
    case Trial = 'trial';
    case Active = 'active';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Trial => 'Trial',
            self::Active => 'Active',
            self::Suspended => 'Suspended',
        };
    }

    /** Herozi badge classes. */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Trial => 'bg-info-subtle text-info',
            self::Active => 'bg-success-subtle text-success',
            self::Suspended => 'bg-danger-subtle text-danger',
        };
    }
}
