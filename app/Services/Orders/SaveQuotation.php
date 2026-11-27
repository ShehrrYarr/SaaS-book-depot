<?php

namespace App\Services\Orders;

use App\Enums\QuotationStatus;
use App\Models\Customer;
use App\Models\Quotation;
use App\Services\Sales\SaleRefused;
use App\Support\Audit;
use App\Support\DocumentNumbers;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Creates or edits a quotation (QT-). Only open quotations can be edited; they move no stock or money. */
final class SaveQuotation
{
    /** @param  list<array{product_unit_id: int, quantity: string, unit_price: string, discount_percent?: ?string}>  $lines */
    public function handle(?Quotation $quotation, Customer $customer, CarbonInterface $date, ?CarbonInterface $validUntil, array $lines, ?string $taxRate = null, ?string $note = null): Quotation
    {
        if ($customer->is_walk_in) {
            throw new InvalidArgumentException('Choose the customer or school the quotation is for.');
        }
        if ($quotation && ! $quotation->isOpen()) {
            throw new SaleRefused("{$quotation->number} is {$quotation->status->label()} and can’t be changed.");
        }
        if ($validUntil && $validUntil->lt($date)) {
            throw new InvalidArgumentException('“Valid until” is before the quotation’s date.');
        }

        $built = DocumentLines::build($lines, $taxRate);

        return DB::transaction(function () use ($quotation, $customer, $date, $validUntil, $built, $taxRate, $note) {
            $values = [
                'customer_id' => $customer->id,
                'quote_date' => $date->toDateString(),
                'valid_until' => $validUntil?->toDateString(),
                'price_level' => $customer->price_level,
                'tax_rate' => $taxRate !== null && $taxRate !== '' ? $taxRate : null,
                'tax_inclusive' => $built['inclusive'],
                'subtotal' => $built['subtotal'],
                'discount' => $built['discount'],
                'tax' => $built['tax'],
                'total' => $built['total'],
                'items_count' => count($built['rows']),
                'note' => filled($note) ? trim($note) : null,
            ];

            if ($quotation) {
                $quotation->update($values);
                $quotation->items()->delete();
            } else {
                $quotation = Quotation::create($values + [
                    'number' => DocumentNumbers::next('quotation'),
                    'status' => QuotationStatus::Open,
                    'user_id' => Auth::guard('web')->id(),
                ]);
                Audit::record('quotation.created', "{$quotation->number} for {$customer->name}: ".money($quotation->total), $quotation);
            }

            $quotation->items()->createMany($built['rows']);

            return $quotation;
        });
    }
}
