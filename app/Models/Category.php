<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Product category, two levels deep (category → subcategory). Top-level
 * categories become the category tabs at the POS. The code is the SKU
 * prefix for products in it (subcategories inherit their parent's).
 */
class Category extends Model
{
    use BelongsToShop;

    public const DEFAULT_SKU_PREFIX = 'ITM';

    protected $fillable = ['shop_id', 'parent_id', 'name', 'code', 'sort_order', 'is_active'];

    protected $attributes = ['is_active' => true, 'sort_order' => 0];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopeTopLevel(Builder $query): void
    {
        $query->whereNull('parent_id');
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }

    /** "Textbooks › Primary" */
    public function fullName(): string
    {
        return $this->parent ? "{$this->parent->name} › {$this->name}" : $this->name;
    }

    public function skuPrefix(): string
    {
        return $this->code ?: ($this->parent?->code ?: self::DEFAULT_SKU_PREFIX);
    }

    /**
     * Top-level categories with their subcategories, for pickers and the
     * category page.
     *
     * @return Collection<int, self>
     */
    public static function tree(bool $activeOnly = false): Collection
    {
        return self::query()->topLevel()->ordered()
            ->when($activeOnly, fn (Builder $q) => $q->where('is_active', true))
            ->with(['children' => fn ($q) => $q->when($activeOnly, fn ($c) => $c->where('is_active', true))])
            ->get();
    }
}
