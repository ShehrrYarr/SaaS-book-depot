<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One entry in the append-only audit trail. Written through App\Support\Audit. */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    /**
     * What the Super Admin portal shows: platform events and everything done
     * by Super Admins (support sessions included). A shop's own staff
     * activity stays with the shop (its Activity log page).
     */
    public function scopeForPlatform(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->where('actor_type', 'admin')->orWhereNull('shop_id'));
    }
}
