<?php

namespace App\Models\Concerns;

use App\Models\Scopes\ShopScope;
use App\Models\Shop;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * For every tenant business model (products, customers, sales, …):
 *  - queries only ever see the current shop's rows (fail-closed ShopScope);
 *  - new rows get the current shop's id automatically;
 *  - a row can't be created for, or moved to, a different shop.
 */
trait BelongsToShop
{
    public static function bootBelongsToShop(): void
    {
        static::addGlobalScope(new ShopScope);

        static::creating(function (Model $model) {
            if (empty($model->shop_id)) {
                $model->shop_id = CurrentShop::getOrFail()->id;

                return;
            }

            if (CurrentShop::has() && ! CurrentShop::isBypassed() && (int) $model->shop_id !== CurrentShop::id()) {
                throw new LogicException(sprintf('Refusing to create %s for another shop.', $model::class));
            }
        });

        static::updating(function (Model $model) {
            if ($model->isDirty('shop_id')) {
                throw new LogicException(sprintf('Refusing to move %s to another shop.', $model::class));
            }
        });
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }
}
