<?php

namespace App\Models\Scopes;

use App\Exceptions\MissingShopContext;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Limits tenant models to the current shop. Fails closed: with no current
 * shop the query throws rather than returning every shop's rows.
 */
class ShopScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (CurrentShop::isBypassed()) {
            return;
        }

        $shopId = CurrentShop::id() ?? throw MissingShopContext::forModel($model);

        $builder->where($model->qualifyColumn('shop_id'), $shopId);
    }
}
