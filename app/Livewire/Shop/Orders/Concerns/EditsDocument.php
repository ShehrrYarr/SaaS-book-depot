<?php

namespace App\Livewire\Shop\Orders\Concerns;

use App\Enums\PriceLevel;
use App\Livewire\Concerns\WithItemPicker;
use App\Models\Customer;
use App\Models\ProductUnit;
use App\Models\ProductVariant;
use App\Models\QuotationItem;
use App\Models\SalesOrderItem;
use App\Services\Sales\SaleMath;
use App\Support\Decimal;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Support\Str;
use Throwable;

/**
 * The shared part of the quotation and sales order forms: the customer,
 * items picked by search or scan at the customer's price level (each line's
 * price and discount % can be changed), and live totals.
 */
trait EditsDocument
{
    use WithItemPicker;

    public string $customerId = '';

    public string $date = '';

    /** Valid until (quotations) or deliver by (orders), dd/mm/yyyy. */
    public string $secondDate = '';

    public string $taxRate = '';

    public string $note = '';

    public string $allDiscount = '';

    /** @var list<array{key: string, id: ?int, variant_id: int, unit_id: int, quantity: string, unit_price: string, discount_percent: string, custom: bool, delivered: string}> */
    public array $lines = [];

    protected function customer(): ?Customer
    {
        return $this->customerId !== '' ? Customer::query()->listed()->find((int) $this->customerId) : null;
    }

    protected function level(): PriceLevel
    {
        return $this->customer()?->price_level ?? PriceLevel::Retail;
    }

    /** @param  iterable<QuotationItem|SalesOrderItem>  $items */
    protected function loadLines(iterable $items, bool $keepIds): void
    {
        foreach ($items as $item) {
            $this->lines[] = [
                'key' => Str::random(8),
                'id' => $keepIds ? $item->id : null,
                'variant_id' => $item->variant_id,
                'unit_id' => $item->product_unit_id,
                'quantity' => Decimal::trim($item->quantity),
                'unit_price' => Decimal::trim($item->unit_price),
                'discount_percent' => Decimal::isZero($item->discount_percent) ? '' : Decimal::trim($item->discount_percent),
                'custom' => true,
                'delivered' => $item instanceof SalesOrderItem ? Decimal::trim($item->delivered_quantity) : '0',
            ];
        }
    }

    protected function itemPicked(ProductVariant $variant, ?ProductUnit $unit = null): void
    {
        $unit ??= $variant->units->firstWhere('is_base', true);
        if (! $unit) {
            return;
        }

        foreach ($this->lines as $i => $line) {
            if ($line['unit_id'] === $unit->id && $line['id'] === null) {
                $this->lines[$i]['quantity'] = Decimal::trim(Decimal::add(is_numeric($line['quantity']) ? $line['quantity'] : 0, 1));

                return;
            }
        }

        $this->lines[] = [
            'key' => Str::random(8),
            'id' => null,
            'variant_id' => $variant->id,
            'unit_id' => $unit->id,
            'quantity' => '1',
            'unit_price' => Decimal::trim($unit->priceFor($this->level())),
            'discount_percent' => $this->allDiscount !== '' && is_numeric($this->allDiscount) ? $this->allDiscount : '',
            'custom' => false,
            'delivered' => '0',
        ];
    }

    public function updatedCustomerId(): void
    {
        $this->reprice();
    }

    public function updatedLines(mixed $value, string $key): void
    {
        [$index, $field] = array_pad(explode('.', $key, 2), 2, null);
        if (! isset($this->lines[$index])) {
            return;
        }

        if ($field === 'unit_id') {
            $this->lines[$index]['unit_id'] = (int) $value;
            $this->lines[$index]['custom'] = false;
            $this->reprice();
        } elseif ($field === 'unit_price') {
            $this->lines[$index]['custom'] = true;
        }
    }

    /** Lines whose price wasn't typed in take the customer's level price. */
    private function reprice(): void
    {
        $units = ProductUnit::query()->whereKey(collect($this->lines)->pluck('unit_id'))->get()->keyBy('id');
        $level = $this->level();

        foreach ($this->lines as $i => $line) {
            if (! $line['custom'] && ($unit = $units[$line['unit_id']] ?? null)) {
                $this->lines[$i]['unit_price'] = Decimal::trim($unit->priceFor($level));
            }
        }
    }

    public function applyDiscountToAll(): void
    {
        $this->validateOnly('allDiscount', ['allDiscount' => ['nullable', 'numeric', 'min:0', 'max:100']], [], ['allDiscount' => 'discount']);
        foreach ($this->lines as $i => $line) {
            $this->lines[$i]['discount_percent'] = $this->allDiscount;
        }
    }

    public function removeLine(int $index): void
    {
        if (isset($this->lines[$index]) && Decimal::isPositive($this->lines[$index]['delivered'])) {
            $this->addError("lines.$index.quantity", 'Delivered already, so it stays on the order.');

            return;
        }

        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
    }

    protected function lineRules(): array
    {
        return [
            'customerId' => ['required'],
            'taxRate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'note' => ['nullable', 'string', 'max:1000'],
            'lines' => ['required', 'array', 'min:1', 'max:500'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'lines.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    protected function lineMessages(): array
    {
        return ['customerId.required' => 'Choose the customer or school.', 'lines.required' => 'Add at least one item.', 'lines.min' => 'Add at least one item.'];
    }

    protected function lineAttributes(): array
    {
        return ['lines.*.quantity' => 'quantity', 'lines.*.unit_price' => 'price', 'lines.*.discount_percent' => 'discount', 'taxRate' => 'GST rate'];
    }

    /** @return list<array{id: ?int, product_unit_id: int, quantity: string, unit_price: string, discount_percent: ?string}> */
    protected function linesForSaving(): array
    {
        return array_map(fn ($line) => [
            'id' => $line['id'],
            'product_unit_id' => (int) $line['unit_id'],
            'quantity' => (string) $line['quantity'],
            'unit_price' => (string) $line['unit_price'],
            'discount_percent' => $line['discount_percent'] !== '' ? (string) $line['discount_percent'] : null,
        ], $this->lines);
    }

    /** Live totals; blank while a field holds something that isn't a number. */
    protected function liveTotals(): ?array
    {
        if ($this->lines === []) {
            return ['subtotal' => '0', 'discount' => '0', 'tax' => '0', 'total' => '0', 'lines' => []];
        }

        try {
            $units = ProductUnit::query()->with('variant.product')->whereKey(collect($this->lines)->pluck('unit_id'))->get()->keyBy('id');
            $rows = array_map(function ($line) use ($units) {
                $gross = Decimal::round(Decimal::mul($line['quantity'], $line['unit_price']), 2);
                $product = $units[$line['unit_id']]?->variant->product;

                return [
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'discount' => SaleMath::discountFrom($line['discount_percent'] !== '' ? $line['discount_percent'].'%' : '', $gross),
                    'tax_rate' => $this->taxRate !== '' ? $this->taxRate : ($product?->tax_rate ?? '0'),
                ];
            }, $this->lines);

            $math = SaleMath::totals($rows, '0', (bool) CurrentShop::getOrFail()->setting('sales.tax_inclusive', false));
            $math['discount'] = Decimal::sum(array_column($math['lines'], 'discount'));

            return $math;
        } catch (Throwable) {
            return null;
        }
    }

    protected function viewData(): array
    {
        $variants = ProductVariant::query()->with(['product.baseUnit', 'units.unit', 'stockLevels'])
            ->whereKey(collect($this->lines)->pluck('variant_id')->unique())->get()->keyBy('id');

        return [
            'variants' => $variants,
            'customers' => Customer::query()->listed()->where('is_active', true)->orderByRaw("CASE WHEN type = 'school' THEN 0 ELSE 1 END")->orderBy('name')->get(['id', 'name', 'type', 'city', 'price_level']),
            'customer' => $this->customer(),
            'totals' => $this->liveTotals(),
        ];
    }
}
