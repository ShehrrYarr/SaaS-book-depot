<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * An item as customers know it. Stock and SKUs belong to its variants (one
 * variant when it has no options); prices and barcodes to the variants'
 * units. Created and edited only through App\Services\Catalog\SaveProduct.
 */
class Product extends Model
{
    use BelongsToShop;

    public const MAX_OPTIONS = 3;

    /** Suggested option names in the product form. */
    public const OPTION_SUGGESTIONS = ['Size', 'Colour', 'Ruling', 'GSM', 'Pages', 'Edition'];

    protected $fillable = [
        'shop_id', 'category_id', 'brand_id', 'grade_id', 'base_unit_id', 'name', 'subject', 'edition',
        'isbn', 'description', 'tax_rate', 'track_stock', 'options', 'is_active',
    ];

    protected $attributes = ['track_stock' => true, 'is_active' => true];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'tax_rate' => 'decimal:2',
            'track_stock' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    public function baseUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'base_unit_id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order')->orderBy('id');
    }

    public function units(): HasMany
    {
        return $this->hasMany(ProductUnit::class);
    }

    public function stockLevels(): HasManyThrough
    {
        return $this->hasManyThrough(StockLevel::class, ProductVariant::class, 'product_id', 'variant_id');
    }

    /** @return list<string> */
    public function optionNames(): array
    {
        return array_values(array_filter($this->options ?? [], fn ($name) => filled($name)));
    }

    public function hasOptions(): bool
    {
        return $this->optionNames() !== [];
    }

    /** Matches the name, ISBN, SKU or any barcode. */
    public function scopeSearch(Builder $query, string $term): void
    {
        $term = trim($term);
        if ($term === '') {
            return;
        }

        $like = '%'.addcslashes($term, '%_\\').'%';
        $isbn = self::normalizeIsbn($term);

        $query->where(function (Builder $q) use ($like, $term, $isbn) {
            $q->where('products.name', 'like', $like)
                ->orWhereHas('variants', fn (Builder $v) => $v->where('sku', 'like', $like))
                ->orWhereHas('units', fn (Builder $u) => $u->where('barcode', $term));

            if ($isbn !== null && strlen($isbn) >= 4) {
                $q->orWhere('products.isbn', 'like', '%'.$isbn.'%');
            }
        });
    }

    /** Keeps digits (and a final X of an ISBN-10): "978-969-0-01234-5" → "9789690012345". */
    public static function normalizeIsbn(?string $isbn): ?string
    {
        $clean = strtoupper(preg_replace('/[^0-9Xx]/', '', (string) $isbn));
        $clean = preg_replace('/X(?!$)/', '', $clean);

        return $clean === '' ? null : $clean;
    }

    /** The picture's address, or null when the item shows its drawn stand-in (<x-product-picture>). */
    public function imageUrl(): ?string
    {
        return $this->image_path
            ? route('shop.media.product', ['product' => $this->id, 'v' => substr(md5($this->image_path), 0, 10)])
            : null;
    }

    /** The stand-in's colour (1–8), taken from the top category so a shelf of textbooks looks alike. */
    public function tone(): int
    {
        return ((int) ($this->category?->parent_id ?? $this->category_id) % 8) + 1;
    }

    /** Two letters for small stand-ins: "Crescent English Reader 5" → "CE". */
    public function initials(): string
    {
        $words = array_values(array_filter(preg_split('/[\s\-—()\/]+/u', $this->name) ?: [], fn ($word) => preg_match('/^\p{L}/u', $word)));
        $letters = array_map(fn ($word) => mb_substr($word, 0, 1), array_slice($words, 0, 2));

        return mb_strtoupper(implode('', $letters) ?: mb_substr($this->name, 0, 2));
    }

    /** Has this product ever moved stock or been put in a class set? Then it can be archived but not deleted. */
    public function isInUse(): bool
    {
        $variantIds = $this->variants()->pluck('id');

        return StockMovement::query()->whereIn('variant_id', $variantIds)->exists()
            || ClassSetItem::query()->whereIn('variant_id', $variantIds)->exists();
    }
}
