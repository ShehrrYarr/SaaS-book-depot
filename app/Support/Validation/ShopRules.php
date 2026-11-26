<?php

namespace App\Support\Validation;

use App\Enums\ShopStatus;
use App\Models\Shop;
use Illuminate\Validation\Rule;

/** Validation shared by the Super Admin's create and edit screens and the shop's own settings page. */
final class ShopRules
{
    public const SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    /** @return array<string, mixed> */
    public static function details(?Shop $shop = null): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'min:3', 'max:60', 'regex:'.self::SLUG_PATTERN, Rule::unique('shops', 'slug')->ignore($shop?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'ntn' => ['nullable', 'string', 'max:30'],
            'strn' => ['nullable', 'string', 'max:30'],
        ];
    }

    /** @return array<string, mixed> */
    public static function subscription(): array
    {
        return [
            'status' => ['required', Rule::enum(ShopStatus::class)],
            'planName' => ['nullable', 'string', 'max:60'],
            'expiresAt' => ['nullable', 'date_format:d/m/Y'],
        ];
    }

    /** @return array<string, mixed> */
    public static function logo(): array
    {
        return ['logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024']];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return ['slug.regex' => 'Use lowercase letters, numbers and single dashes, e.g. al-noor.'];
    }

    /** @return array<string, string> */
    public static function attributes(): array
    {
        return [
            'slug' => 'shop code',
            'ntn' => 'NTN',
            'strn' => 'STRN',
            'planName' => 'plan',
            'expiresAt' => 'expiry date',
            'adminName' => 'admin name',
            'adminEmail' => 'admin email',
            'adminPassword' => 'password',
        ];
    }
}
