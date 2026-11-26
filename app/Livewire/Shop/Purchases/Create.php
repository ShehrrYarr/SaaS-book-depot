<?php

namespace App\Livewire\Shop\Purchases;

use App\Enums\PaymentMethod;
use App\Livewire\Concerns\WithItemPicker;
use App\Livewire\Shop\Suppliers\Concerns\EditsSupplier;
use App\Models\Account;
use App\Models\ProductUnit;
use App\Models\ProductVariant;
use App\Models\PurchaseBillItem;
use App\Models\Supplier;
use App\Services\Purchasing\PurchaseMath;
use App\Services\Purchasing\RecordPurchaseBill;
use App\Support\DateInput;
use App\Support\Decimal;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Enter a supplier's bill (permission: suppliers.manage). Items are scanned
 * or searched like an adjustment; each line is bought in a unit (piece,
 * dozen, carton…) at a cost less an optional trade discount %. The bill can
 * be paid in full, in part or not at all (on credit). ?supplier=ID picks the
 * supplier.
 */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('New purchase bill')]
class Create extends Component
{
    use EditsSupplier, WithItemPicker;

    public string $supplierId = '';

    public string $supplierInvoiceNo = '';

    public string $billDate = '';

    public string $discount = '';

    public string $otherCharges = '';

    public string $paidNow = '';

    /** "accountId:method" from Account::paymentOptions() (cash or bank transfer) */
    public string $paidVia = '';

    public string $paymentReference = '';

    public bool $updateCostPrices = true;

    public string $note = '';

    /** @var list<array{key: string, variant_id: int, unit_id: int, quantity: string, unit_cost: string, discount_percent: string}> */
    public array $lines = [];

    public function mount(): void
    {
        $this->billDate = DateInput::today();
        $this->paidVia = (string) $this->paymentOptions()->first()['key'];

        $supplierId = (int) request()->query('supplier');
        if ($supplierId && Supplier::query()->where('is_active', true)->whereKey($supplierId)->exists()) {
            $this->supplierId = (string) $supplierId;
        }
    }

    protected function supplierSaved(Supplier $supplier): void
    {
        if ($supplier->is_active) {
            $this->supplierId = (string) $supplier->id;
        }
    }

    protected function pickerScope(Builder $query): void
    {
        $query->where('products.track_stock', true);
    }

    protected function itemPicked(ProductVariant $variant, ?ProductUnit $unit = null): void
    {
        $unit ??= $variant->units->firstWhere('is_base', true);
        if (! $unit) {
            return;
        }

        foreach ($this->lines as $i => $line) {
            if ($line['variant_id'] === $variant->id && $line['unit_id'] === $unit->id) {
                $this->lines[$i]['quantity'] = Decimal::trim(Decimal::add(is_numeric($line['quantity']) ? $line['quantity'] : 0, 1));

                return;
            }
        }

        [$cost, $discount] = $this->lastCost($variant, $unit);
        $this->lines[] = [
            'key' => Str::random(8),
            'variant_id' => $variant->id,
            'unit_id' => $unit->id,
            'quantity' => '1',
            'unit_cost' => $cost,
            'discount_percent' => $discount,
        ];
    }

    /**
     * What the item cost last time, as entered then (before its trade
     * discount) and scaled to this unit; else its usual cost price.
     *
     * @return array{0: string, 1: string} cost per unit, discount %
     */
    private function lastCost(ProductVariant $variant, ProductUnit $unit): array
    {
        $last = PurchaseBillItem::query()
            ->join('purchase_bills', 'purchase_bills.id', '=', 'purchase_bill_items.purchase_bill_id')
            ->where('purchase_bills.shop_id', CurrentShop::id())->whereNull('purchase_bills.voided_at')
            ->where('purchase_bill_items.variant_id', $variant->id)
            ->orderByRaw('purchase_bills.supplier_id = ? DESC', [(int) $this->supplierId])
            ->orderByDesc('purchase_bills.bill_date')->orderByDesc('purchase_bill_items.id')
            ->first(['purchase_bill_items.unit_cost', 'purchase_bill_items.factor', 'purchase_bill_items.discount_percent']);

        if ($last) {
            $perBase = Decimal::div($last->unit_cost, $last->factor);

            return [
                Decimal::trim(Decimal::round(Decimal::mul($perBase, $unit->factor), 2)),
                Decimal::isZero($last->discount_percent) ? '' : Decimal::trim($last->discount_percent),
            ];
        }

        $cost = $variant->cost_price ?? $variant->avg_cost;

        return [Decimal::isPositive($cost) ? Decimal::trim(Decimal::round(Decimal::mul($cost, $unit->factor), 2)) : '', ''];
    }

    /** Switching a line to another pack resets its cost for that pack. */
    public function updatedLines(mixed $value, string $key): void
    {
        [$index, $field] = array_pad(explode('.', $key, 2), 2, null);

        if ($field !== 'unit_id' || ! isset($this->lines[$index])) {
            return;
        }

        $this->lines[$index]['unit_id'] = (int) $value;
        $unit = ProductUnit::query()->with('variant')->find((int) $value);
        if ($unit) {
            [$this->lines[$index]['unit_cost'], $this->lines[$index]['discount_percent']] = $this->lastCost($unit->variant, $unit);
        }
    }

    public function removeLine(int $index): void
    {
        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
    }

    /** Paying a supplier: cash or a bank transfer, never the card machine. */
    private function paymentOptions(): Collection
    {
        return Account::paymentOptions()->reject(fn ($option) => $option['method'] === PaymentMethod::Card)->values();
    }

    /** @return array{subtotal: string, discount: string, other_charges: string, total: string, lines: list<array{line_total: string, landed_total: string}>} */
    private function totals(): array
    {
        $number = fn ($value) => is_numeric($value) ? (string) $value : '0';

        return PurchaseMath::bill(
            array_map(fn ($line) => [
                'quantity' => $number($line['quantity']),
                'unit_cost' => $number($line['unit_cost']),
                'discount_percent' => $number($line['discount_percent']),
            ], $this->lines),
            $number($this->discount),
            $number($this->otherCharges),
        );
    }

    public function payInFull(): void
    {
        $this->paidNow = Decimal::trim($this->totals()['total']);
    }

    public function save(RecordPurchaseBill $recorder): void
    {
        $this->authorize('suppliers.manage');

        $this->validate([
            'supplierId' => ['required', Rule::in(Supplier::query()->where('is_active', true)->pluck('id')->map(fn ($id) => (string) $id))],
            'supplierInvoiceNo' => ['nullable', 'string', 'max:60'],
            'billDate' => DateInput::rules(),
            'discount' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'otherCharges' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'paidNow' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'paidVia' => [filled($this->paidNow) && Decimal::isPositive(is_numeric($this->paidNow) ? $this->paidNow : 0) ? 'required' : 'nullable', Rule::in($this->paymentOptions()->pluck('key'))],
            'paymentReference' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:1000'],
            'lines' => ['required', 'array', 'min:1', 'max:300'],
            'lines.*.unit_id' => ['required', 'integer'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'lines.*.unit_cost' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'lines.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [
            'supplierId.required' => 'Choose the supplier.',
            'supplierId.in' => 'Choose the supplier.',
            'lines.required' => 'Add at least one item.',
            'lines.*.quantity.gt' => 'Enter more than zero.',
            'lines.*.unit_cost.required' => 'Enter the cost.',
        ], [
            'supplierInvoiceNo' => 'supplier’s bill number', 'otherCharges' => 'other charges', 'paidNow' => 'amount paid',
            'paidVia' => 'account', 'lines.*.quantity' => 'quantity', 'lines.*.unit_cost' => 'cost', 'lines.*.discount_percent' => 'discount',
        ]);

        // Each line's unit must still belong to its item.
        $units = ProductUnit::query()->whereKey(collect($this->lines)->pluck('unit_id'))->get()->keyBy('id');
        foreach ($this->lines as $i => $line) {
            if (($units[$line['unit_id']] ?? null)?->variant_id !== $line['variant_id']) {
                throw ValidationException::withMessages(["lines.$i.unit_id" => 'Choose how this item was bought.']);
            }
        }

        $totals = $this->totals();
        $paid = is_numeric($this->paidNow) ? Decimal::round($this->paidNow, 2) : '0';
        if (Decimal::cmp($paid, $totals['total']) > 0) {
            throw ValidationException::withMessages(['paidNow' => 'That’s more than the bill. Record an advance as a separate payment.']);
        }
        $option = $this->paymentOptions()->firstWhere('key', $this->paidVia);

        try {
            $bill = $recorder->handle(
                Supplier::query()->findOrFail((int) $this->supplierId),
                DateInput::parse($this->billDate),
                array_map(fn ($line) => [
                    'product_unit_id' => (int) $line['unit_id'],
                    'quantity' => (string) $line['quantity'],
                    'unit_cost' => (string) $line['unit_cost'],
                    'discount_percent' => $line['discount_percent'] === '' ? '0' : (string) $line['discount_percent'],
                ], $this->lines),
                $this->supplierInvoiceNo,
                $this->discount === '' ? '0' : $this->discount,
                $this->otherCharges === '' ? '0' : $this->otherCharges,
                Decimal::isPositive($paid) && $option ? [
                    'amount' => $paid,
                    'account' => Account::query()->findOrFail($option['account_id']),
                    'method' => $option['method'],
                    'reference_no' => $this->paymentReference,
                ] : null,
                $this->updateCostPrices,
                $this->note,
            );
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['discount' => $e->getMessage()]);
        }

        session()->flash('toast', ['message' => "Saved {$bill->number}."]);
        $this->redirectRoute('shop.purchases.show', ['bill' => $bill], navigate: true);
    }

    public function render(): View
    {
        $variants = ProductVariant::query()->with(['product.baseUnit', 'units.unit', 'stockLevels'])
            ->whereKey(collect($this->lines)->pluck('variant_id')->unique())->get()->keyBy('id');
        $suppliers = Supplier::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'city', 'balance']);
        $supplier = $this->supplierId !== '' ? $suppliers->firstWhere('id', (int) $this->supplierId) : null;
        $totals = $this->totals();
        $paid = is_numeric($this->paidNow) ? $this->paidNow : '0';

        return view('livewire.shop.purchases.create', [
            'variants' => $variants,
            'suppliers' => $suppliers,
            'supplier' => $supplier,
            'totals' => $totals,
            'owedAfter' => $supplier ? Decimal::sub(Decimal::add($supplier->balance, $totals['total']), $paid) : null,
            'options' => $this->paymentOptions(),
        ]);
    }
}
