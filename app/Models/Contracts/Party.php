<?php

namespace App\Models\Contracts;

use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * A customer, school or supplier: someone the shop keeps a running account
 * with. The balance is what a customer owes the shop, or what the shop owes
 * a supplier; negative means an advance.
 *
 * @property int $id
 * @property string $name
 * @property string $balance
 * @property string $opening_balance
 */
interface Party
{
    public function isSupplier(): bool;

    /** "customer", "school" or "supplier", for messages. */
    public function kindLabel(): string;

    public function ledgerEntries(): MorphMany;

    public function payments(): MorphMany;

    /** The direction money normally moves: in from customers, out to suppliers. */
    public function settlementDirection(): string;

    public function showUrl(): string;
}
