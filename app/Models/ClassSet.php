<?php

namespace App\Models;

use App\Enums\PriceLevel;
use App\Models\Concerns\BelongsToShop;
use App\Support\Decimal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The booklist of one class at one school (or any school) for an academic
 * session. Selling it at the POS adds its items to the cart, where the
 * cashier can untick what the student already has.
 */
class ClassSet extends Model
{
    use BelongsToShop;

    protected $fillable = ['shop_id', 'academic_session_id', 'school_id', 'grade_id', 'label', 'notes', 'is_active', 'copied_from_id'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'academic_session_id');
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'school_id');
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ClassSetItem::class)->orderBy('sort_order')->orderBy('id');
    }

    /** "Class 5 · Science group" */
    public function title(): string
    {
        return $this->grade->name.($this->label ? ' · '.$this->label : '');
    }

    public function schoolName(): string
    {
        return $this->school?->name ?? 'Any school';
    }

    /** Total of the set's items at a price level (needs items.variant.baseUnit loaded). */
    public function total(PriceLevel $level = PriceLevel::Retail, bool $includeOptional = false): string
    {
        return Decimal::round(Decimal::sum($this->items
            ->filter(fn (ClassSetItem $item) => $includeOptional || ! $item->is_optional)
            ->map(fn (ClassSetItem $item) => Decimal::mul($item->quantity, $item->variant->baseUnit?->priceFor($level) ?? 0))), 2);
    }
}
