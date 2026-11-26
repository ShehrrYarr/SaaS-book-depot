<?php

namespace App\Exceptions;

use Illuminate\Database\Eloquent\Model;
use RuntimeException;

/** Thrown when tenant data is touched without a current shop: a bug, never a user error. */
class MissingShopContext extends RuntimeException
{
    public static function create(): self
    {
        return new self('No current shop is set. Wrap the code in CurrentShop::runAs($shop, …).');
    }

    public static function forModel(Model $model): self
    {
        return new self(sprintf(
            'Queried %s without a current shop. Wrap the code in CurrentShop::runAs($shop, …), or use CurrentShop::bypass() for deliberate cross-shop work.',
            $model::class,
        ));
    }
}
