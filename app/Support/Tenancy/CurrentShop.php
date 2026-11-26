<?php

namespace App\Support\Tenancy;

use App\Exceptions\MissingShopContext;
use App\Models\Shop;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;

/**
 * The shop the current request (or job, command, test) is working for.
 *
 * Set by the SetCurrentShop middleware for /shop/{slug} routes, including
 * Livewire updates. Everything tenant-scoped reads it: the ShopScope on
 * business models, Spatie's permission "team", and route('shop.*') URLs.
 * Outside a shop request it's empty, and tenant queries fail instead of
 * silently returning every shop's data.
 */
final class CurrentShop
{
    private ?Shop $shop = null;

    private int $bypassDepth = 0;

    public static function set(?Shop $shop): void
    {
        self::instance()->shop = $shop;

        setPermissionsTeamId($shop?->id);
        URL::defaults(['shop' => $shop?->slug]);
        View::share('currentShop', $shop);
    }

    public static function get(): ?Shop
    {
        return self::instance()->shop;
    }

    public static function id(): ?int
    {
        return self::instance()->shop?->id;
    }

    public static function has(): bool
    {
        return self::instance()->shop !== null;
    }

    public static function getOrFail(): Shop
    {
        return self::get() ?? throw MissingShopContext::create();
    }

    public static function forget(): void
    {
        self::set(null);
    }

    /** Run a callback in another shop's context (e.g. Super Admin actions, seeders), then restore. */
    public static function runAs(Shop $shop, callable $callback): mixed
    {
        $previous = self::get();
        self::set($shop);

        try {
            return $callback();
        } finally {
            self::set($previous);
        }
    }

    /**
     * Run a callback with the shop scope switched off, for deliberate
     * cross-shop work such as platform metrics. Use sparingly.
     */
    public static function bypass(callable $callback): mixed
    {
        $instance = self::instance();
        $instance->bypassDepth++;

        try {
            return $callback();
        } finally {
            $instance->bypassDepth--;
        }
    }

    public static function isBypassed(): bool
    {
        return self::instance()->bypassDepth > 0;
    }

    private static function instance(): self
    {
        return app(self::class);
    }
}
