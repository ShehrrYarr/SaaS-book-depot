<?php

namespace App\Models;

use App\Enums\StockMovementType;
use App\Models\Concerns\BelongsToShop;
use App\Support\Decimal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * One row of the append-only stock ledger, in base units. Never updated or
 * deleted: corrections are new movements. Written by StockService only.
 */
class StockMovement extends Model
{
    use BelongsToShop;

    public const UPDATED_AT = null;

    protected $fillable = [
        'shop_id', 'location_id', 'variant_id', 'type', 'quantity', 'balance_after', 'unit_cost',
        'unit_label', 'unit_quantity', 'reference_type', 'reference_id', 'note', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'type' => StockMovementType::class,
            'quantity' => 'decimal:3',
            'balance_after' => 'decimal:3',
            'unit_cost' => 'decimal:4',
            'unit_quantity' => 'decimal:3',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Stock movements are append-only.'));
        static::deleting(fn () => throw new \LogicException('Stock movements are append-only.'));
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    public function isIncoming(): bool
    {
        return Decimal::isPositive($this->quantity);
    }

    /** Value of the movement at cost (signed). */
    public function costValue(): string
    {
        return Decimal::round(Decimal::mul($this->quantity, $this->unit_cost), 2);
    }

    /** "2 Dozen" when entered in a pack, else the base quantity. */
    public function enteredAs(): ?string
    {
        if ($this->unit_label === null || $this->unit_quantity === null) {
            return null;
        }

        return qty(Decimal::abs($this->unit_quantity)).' '.$this->unit_label;
    }
}
