<?php

namespace App\Enums;

enum AccountType: string
{
    case Cash = 'cash';
    case Bank = 'bank';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Cash',
            self::Bank => 'Bank account',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Cash => 'ri-money-dollar-box-line',
            self::Bank => 'ri-bank-line',
        };
    }
}
