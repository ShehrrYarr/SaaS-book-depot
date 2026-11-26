<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Documents that are never edited or deleted once saved (payments, bills,
 * transfers…). A mistake is voided with a reason by App\Services\Money\VoidDocument,
 * which posts reversing ledger rows and stamps these columns.
 */
trait Voidable
{
    public function initializeVoidable(): void
    {
        $this->mergeCasts(['voided_at' => 'datetime']);
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function scopeNotVoided(Builder $query): void
    {
        $query->whereNull($this->qualifyColumn('voided_at'));
    }
}
