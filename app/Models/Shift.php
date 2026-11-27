<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A cashier's session at the till: opened with a float, closed by counting
 * the cash. The cash expected in the drawer is the float plus every Cash in
 * Hand movement the cashier made while it was open (see
 * App\Services\Sales\Shifts). A cashier has at most one open shift.
 */
class Shift extends Model
{
    use BelongsToShop;

    protected $fillable = [
        'shop_id', 'number', 'user_id', 'opened_at', 'opening_float', 'closed_at', 'closed_by',
        'expected_cash', 'counted_cash', 'difference', 'closing_note',
    ];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'opening_float' => 'decimal:2',
            'expected_cash' => 'decimal:2',
            'counted_cash' => 'decimal:2',
            'difference' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(SaleReturn::class);
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('closed_at');
    }

    public static function openFor(User|int $user): ?self
    {
        return static::query()->open()->where('user_id', $user instanceof User ? $user->id : $user)->latest('id')->first();
    }

    public function isOpen(): bool
    {
        return $this->closed_at === null;
    }

    public function title(): string
    {
        return "Shift #{$this->number}";
    }
}
