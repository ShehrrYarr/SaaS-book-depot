<?php

namespace App\Enums;

/** How money moved: the account says where it went, the method says how. */
enum PaymentMethod: string
{
    case Cash = 'cash';
    case Bank = 'bank';
    case Card = 'card';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Cash',
            self::Bank => 'Bank transfer',
            self::Card => 'Card',
        };
    }
}
