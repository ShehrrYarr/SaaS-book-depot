<?php

namespace App\Models;

use App\Enums\PriceLevel;
use App\Enums\QuotationStatus;
use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A price offer (QT-), usually to a school. It moves no stock or money; it
 * can be edited while open and turned into a sales order. Saved by
 * App\Services\Orders\SaveQuotation.
 */
class Quotation extends Model
{
    use BelongsToShop;

    protected $fillable = [
        'shop_id', 'number', 'customer_id', 'quote_date', 'valid_until', 'price_level', 'tax_rate', 'tax_inclusive',
        'subtotal', 'discount', 'tax', 'total', 'items_count', 'status', 'note', 'user_id',
    ];

    protected $attributes = ['status' => 'open'];

    protected function casts(): array
    {
        return [
            'quote_date' => 'date',
            'valid_until' => 'date',
            'price_level' => PriceLevel::class,
            'status' => QuotationStatus::class,
            'tax_rate' => 'decimal:2',
            'tax_inclusive' => 'boolean',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
            'items_count' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function salesOrder(): HasOne
    {
        return $this->hasOne(SalesOrder::class);
    }

    public function isOpen(): bool
    {
        return $this->status === QuotationStatus::Open;
    }

    public function isExpired(): bool
    {
        return $this->isOpen() && $this->valid_until !== null && $this->valid_until->lt(today());
    }
}
