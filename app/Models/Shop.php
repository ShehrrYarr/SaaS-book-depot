<?php

namespace App\Models;

use App\Enums\ShopStatus;
use App\Models\Scopes\ShopScope;
use App\Support\Permissions\DefaultRoles;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A book depot / school supplier: the tenant. Its slug is its address
 * (/shop/{slug}) and the code staff type on the "Find your shop" page.
 */
class Shop extends Model
{
    use HasFactory;

    /** A banner warns shop staff this many days before the subscription expires. */
    public const EXPIRY_WARNING_DAYS = 7;

    /** Items without their own low-stock alert level use this one (changeable in shop settings). */
    public const DEFAULT_LOW_STOCK_THRESHOLD = 5;

    protected $fillable = [
        'name', 'slug', 'phone', 'email', 'address', 'city', 'logo_path', 'ntn', 'strn',
        'status', 'plan_name', 'expires_at', 'suspension_reason', 'suspended_at', 'settings',
    ];

    /** Mirrors the column default, so new instances have a status before being reloaded. */
    protected $attributes = ['status' => 'trial'];

    protected function casts(): array
    {
        return [
            'status' => ShopStatus::class,
            'expires_at' => 'date',
            'suspended_at' => 'datetime',
            'settings' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** The relation already filters by this shop, so the current-shop scope isn't needed. */
    public function locations(): HasMany
    {
        return $this->hasMany(Location::class)->withoutGlobalScope(ShopScope::class);
    }

    public function roles(): HasMany
    {
        return $this->hasMany(Role::class, 'shop_id');
    }

    /** The location stock goes to until branches are switched on. */
    public function defaultLocation(): Location
    {
        return $this->locations()->where('is_default', true)->firstOrFail();
    }

    /** A value from the settings JSON, e.g. setting('inventory.allow_negative_stock'). */
    public function setting(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings ?? [], $key, $default);
    }

    /** Sets values in the settings JSON (not saved until save()). */
    public function putSettings(array $values): void
    {
        $settings = $this->settings ?? [];
        foreach ($values as $key => $value) {
            data_set($settings, $key, $value);
        }
        $this->settings = $settings;
    }

    /** Selling or removing more than is in stock is blocked unless the shop allows it. */
    public function allowsNegativeStock(): bool
    {
        return (bool) $this->setting('inventory.allow_negative_stock', false);
    }

    /** A credit sale that takes a customer over their limit is refused (true) or only warned about (false, the default). */
    public function blocksOverCreditLimit(): bool
    {
        return $this->setting('sales.credit_limit_action', 'warn') === 'block';
    }

    public function lowStockThreshold(): int
    {
        return (int) $this->setting('inventory.low_stock_threshold', self::DEFAULT_LOW_STOCK_THRESHOLD);
    }

    /** The shop's first Shop Admin account (the one created with the shop). */
    public function primaryAdmin(): ?User
    {
        return CurrentShop::runAs($this, fn () => $this->users()->role(DefaultRoles::SHOP_ADMIN)->orderBy('id')->first());
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->copy()->endOfDay()->isPast();
    }

    /** Why staff can't use the shop right now: 'suspended', 'expired', or null when they can. */
    public function blockedReason(): ?string
    {
        return match (true) {
            $this->status === ShopStatus::Suspended => 'suspended',
            $this->isExpired() => 'expired',
            default => null,
        };
    }

    public function isAccessible(): bool
    {
        return $this->blockedReason() === null;
    }

    /** Whole days until the expiry date (0 = expires today, negative = already expired). */
    public function daysUntilExpiry(): ?int
    {
        return $this->expires_at === null ? null : (int) today()->diffInDays($this->expires_at, false);
    }

    public function isExpiringSoon(): bool
    {
        $days = $this->daysUntilExpiry();

        return $days !== null && $days >= 0 && $days <= self::EXPIRY_WARNING_DAYS;
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path
            ? route('media.shop-logo', ['shop' => $this, 'v' => $this->updated_at?->timestamp])
            : null;
    }

    /** "Al-Noor Book Depot" → "AN". Hyphens split words too. */
    public function initials(): string
    {
        return collect(preg_split('/[\s\-]+/u', $this->name, -1, PREG_SPLIT_NO_EMPTY))->take(2)
            ->map(fn (string $word) => Str::upper(Str::substr($word, 0, 1)))
            ->implode('');
    }

    public function loginUrl(): string
    {
        return route('shop.login', ['shop' => $this]);
    }
}
