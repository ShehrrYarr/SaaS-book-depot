<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use App\Support\Decimal;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * What stock is counted in: one size/colour/… of a product, or the product
 * itself when it has no options. Quantities are in the product's base unit.
 * avg_cost is maintained by StockService only.
 */
class ProductVariant extends Model
{
    use BelongsToShop;

    protected $fillable = [
        'shop_id', 'product_id', 'sku', 'option1', 'option2', 'option3', 'cost_price',
        'low_stock_threshold', 'sort_order', 'is_active',
    ];

    protected $attributes = ['is_active' => true, 'avg_cost' => 0, 'sort_order' => 0];

    protected function casts(): array
    {
        return [
            'cost_price' => 'decimal:4',
            'avg_cost' => 'decimal:4',
            'low_stock_threshold' => 'decimal:3',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** This variant's own picture, else the product's; null for the drawn stand-in. */
    public function imageUrl(): ?string
    {
        return $this->image_path
            ? route('shop.media.variant', ['variant' => $this->id, 'v' => substr(md5($this->image_path), 0, 10)])
            : $this->product?->imageUrl();
    }

    /** Base unit first, then packs from smallest to largest. */
    public function units(): HasMany
    {
        return $this->hasMany(ProductUnit::class, 'variant_id')->orderByDesc('is_base')->orderBy('factor');
    }

    public function baseUnit(): HasOne
    {
        return $this->hasOne(ProductUnit::class, 'variant_id')->where('is_base', true);
    }

    public function stockLevels(): HasMany
    {
        return $this->hasMany(StockLevel::class, 'variant_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'variant_id');
    }

    /** @return list<string> */
    public function optionValues(): array
    {
        return array_values(array_filter([$this->option1, $this->option2, $this->option3], fn ($v) => filled($v)));
    }

    /** "28 / White", or '' for a product without options. */
    public function label(): string
    {
        return implode(' / ', $this->optionValues());
    }

    /** "School shirt — 28 / White" (needs the product loaded). */
    public function displayName(): string
    {
        $label = $this->label();

        return $this->product->name.($label !== '' ? ' — '.$label : '');
    }

    /** Stock on hand across all locations, in base units. */
    public function onHand(): string
    {
        $levels = $this->relationLoaded('stockLevels') ? $this->stockLevels : $this->stockLevels()->get();

        return Decimal::sum($levels->pluck('quantity'));
    }

    /** The alert level: the variant's own, else the shop default (0 = no alert). */
    public function effectiveLowStockThreshold(): string
    {
        return $this->low_stock_threshold ?? (string) CurrentShop::getOrFail()->lowStockThreshold();
    }
}
