<?php

namespace App\Support;

use App\Support\Permissions\DefaultRoles;
use Illuminate\Support\Carbon;
use Livewire\Component;

/**
 * The public demo site (BOOKDEPOT_DEMO=true): visitors sign in with one
 * click as one of the demo shop's staff, can use the shop as staff would,
 * but can't change anything that would lock other visitors out (accounts,
 * staff, roles, shop settings). Everything is rebuilt every night by
 * `bookdepot:demo-reset`.
 */
final class Demo
{
    /** The role key in /try/{role} → the role it signs in as. */
    public const ROLES = [
        'shop-admin' => DefaultRoles::SHOP_ADMIN,
        'cashier' => DefaultRoles::CASHIER,
        'inventory-manager' => DefaultRoles::INVENTORY_MANAGER,
    ];

    /**
     * The shops DemoShopsSeeder makes. The nightly rebuild wipes the database,
     * so it refuses to run where any other shop exists.
     */
    public const SHOPS = ['al-noor', 'iqra', 'city-school'];

    public static function enabled(): bool
    {
        return (bool) config('bookdepot.demo.enabled');
    }

    /** Where a "Try as …" button goes: the demo site, or this site when it is the demo. Null when there's no demo. */
    public static function tryUrl(string $role): ?string
    {
        if ($base = config('bookdepot.demo.url')) {
            return rtrim($base, '/').'/try/'.$role;
        }

        return self::enabled() ? route('demo.try', $role) : null;
    }

    /** "3:00 AM": when the demo is rebuilt each night. */
    public static function resetTime(): string
    {
        return Carbon::createFromFormat('H:i', config('bookdepot.demo.reset_time'))->format('g:i A');
    }

    /**
     * In the demo, changes that could lock other visitors out are refused
     * with a message. Returns true when refused: `if (Demo::refuses($this)) return;`
     */
    public static function refuses(Component $component): bool
    {
        if (! self::enabled()) {
            return false;
        }

        $component->dispatch('toast', type: 'error',
            message: 'This is turned off in the demo so every visitor can still sign in. It works in your own shop.');

        return true;
    }
}
