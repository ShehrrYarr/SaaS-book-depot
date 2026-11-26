<?php

namespace App\Models;

use App\Enums\AdjustmentReason;
use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * A manual stock adjustment or write-off. Its lines are the stock movements
 * that reference it. Created by App\Services\Inventory\RecordAdjustment.
 */
class StockAdjustment extends Model
{
    use BelongsToShop;

    protected $fillable = ['shop_id', 'location_id', 'number', 'direction', 'reason', 'note', 'items_count', 'total_cost', 'user_id'];

    protected function casts(): array
    {
        return [
            'reason' => AdjustmentReason::class,
            'items_count' => 'integer',
            'total_cost' => 'decimal:2',
        ];
    }

    public function movements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'reference')->orderBy('id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function isIncrease(): bool
    {
        return $this->direction === AdjustmentReason::IN;
    }

    public function title(): string
    {
        return $this->reason->isWriteOff() ? 'Write-off' : ($this->isIncrease() ? 'Stock added' : 'Stock removed');
    }
}
