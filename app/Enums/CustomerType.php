<?php

namespace App\Enums;

enum CustomerType: string
{
    case Individual = 'individual';
    case School = 'school';

    public function label(): string
    {
        return match ($this) {
            self::Individual => 'Customer',
            self::School => 'School',
        };
    }
}
