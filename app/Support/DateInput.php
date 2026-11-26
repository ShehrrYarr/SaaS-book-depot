<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/** Dates typed or picked in forms and filters: dd/mm/yyyy, as Pakistani users write them. */
final class DateInput
{
    public const FORMAT = 'd/m/Y';

    public static function parse(?string $value): ?Carbon
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('!'.self::FORMAT, $value);
        } catch (\Throwable) {
            return null;
        }

        return $date && $date->format(self::FORMAT) === $value ? $date : null;
    }

    public static function format(?CarbonInterface $date): string
    {
        return $date?->format(self::FORMAT) ?? '';
    }

    public static function today(): string
    {
        return today()->format(self::FORMAT);
    }

    /** Validation for a document date: dd/mm/yyyy and not in the future. */
    public static function rules(bool $required = true): array
    {
        return [
            $required ? 'required' : 'nullable',
            'date_format:'.self::FORMAT,
            function (string $attribute, mixed $value, \Closure $fail) {
                if (($date = self::parse((string) $value)) && $date->isAfter(today())) {
                    $fail('The date can’t be in the future.');
                }
            },
        ];
    }
}
