<?php

namespace App\Livewire\Shop\PurchaseReturns;

use App\Enums\PaymentMethod;
use App\Livewire\Concerns\WithItemPicker;
use App\Models\Account;
use App\Models\ProductUnit;
use App\Models\ProductVariant;
use App\Models\PurchaseBill;
use App\Models\PurchaseBillItem;
use App\Models\Supplier;
use App\Services\Inventory\InsufficientStock;
use App\Services\Purchasing\RecordPurchaseReturn;
use App\Services\Purchasing\ReturnExceedsBill;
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
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Send stock back to a supplier (permission: suppliers.manage).
 * ?bill=ID returns items from that bill (each line limited to what's left of
 * it); otherwise items are scanned or searched, e.g. unsold books from many
 * bills at the end of the season (?supplier=ID picks the supplier).
 */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Return to supplier')]
class Create extends Component
{
    use WithItemPicker;

    public string $supplierId = '';

    #[Locked]
    public ?int $billId = null;

    public string $returnDate = '';

    public string $refundNow = '';

    public string $paidVia = '';

    public string $refundReference = '';

    public string $note = '';

    /** @var list<array{key: string, variant_id: int, unit_id: int, bill_item_id: ?int, quantity: string, unit_cost: string}> */
    public array $lines = [];

    public function mount(): void
    {
        $this->returnDate = DateInput::today();
        $this->paidVia = (string) $this->refundOptions()->first()['key'];

        if ($billId = (int) request()->query('bill')) {
            $bill = PurchaseBill::query()->notVoided()->with('items.productUnit')->findOrFail($billId);
            $this->billId = $bill->id;
            $this->supplierId = (string) $bill->supplier_id;

            foreach ($bill->items as $item) {
                if (! Decimal::isPositive($item->returnableQuantity())) {
                    continue;
                }
                $this->lines[] = [
                    'key' => Str::random(8),
                    'variant_id' => $item->variant_id,
                    'unit_id' => $item->product_unit_id ?? ProductUnit::query()->where('variant_id', $item->variant_id)->where('is_base', true)->value('id'),
                    'bill_item_id' => $item->id,
                    'quantity' => '',
                    'unit_cost' => Decimal::trim($item->product_unit_id ? $item->landedUnitCost() : Decimal::round($item->landed_cost, 2)),
                ];
            }

            return;
        }

        $supplierId = (int) request()->query('supplier');
        if ($supplierId && Supplier::query()->whereKey($supplierId)->exists()) {
            $this->supplierId = (string) $supplierId;
        }
    }

    protected function pickerScope(Builder $query): void
    {
        $query->where('products.track_stock', true);
    }

    protected function itemPicked(ProductVariant $variant, ?ProductUnit $unit = null): void
    {
        if ($this->billId) {
            return;
        }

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

        $this->lines[] = [
            'key' => Str::random(8),
            'variant_id' => $variant->id,
            'unit_id' => $unit->id,
            'bill_item_id' => null,
            'quantity' => '1',
            'unit_cost' => $this->defaultCost($variant, $unit),
        ];
    }

    /** What it last cost from this supplier (landed), else its average cost, for this unit. */
    private function defaultCost(ProductVariant $variant, ProductUnit $unit): string
    {
        $landed = PurchaseBillItem::query()
            ->join('purchase_bills', 'purchase_bills.id', '=', 'purchase_bill_items.purchase_bill_id')
            ->where('purchase_bills.shop_id', CurrentShop::id())->whereNull('purchase_bills.voided_at')
            ->where('purchase_bills.supplier_id', (int) $this->supplierId)
            ->where('purchase_bill_items.variant_id', $variant->id)
            ->orderByDesc('purchase_bills.bill_date')->orderByDesc('purchase_bill_items.id')
            ->value('purchase_bill_items.landed_cost');

        $perBase = $landed ?? $variant->avg_cost ?? $variant->cost_price;

        return Decimal::isPositive($perBase) ? Decimal::trim(Decimal::round(Decimal::mul($perBase, $unit->factor), 2)) : '';
    }

    public function updatedLines(mixed $value, string $key): void
    {
        [$index, $field] = array_pad(explode('.', $key, 2), 2, null);

        if ($field !== 'unit_id' || ! isset($this->lines[$index]) || $this->billId) {
            return;
        }

        $this->lines[$index]['unit_id'] = (int) $value;
        $unit = ProductUnit::query()->with('variant')->find((int) $value);
        if ($unit) {
            $this->lines[$index]['unit_cost'] = $this->defaultCost($unit->variant, $unit);
        }
    }

    public function removeLine(int $index): void
    {
        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
    }

    /** A supplier refunds in cash or into the bank. */
    private function refundOptions(): Collection
    {
        return Account::paymentOptions()->reject(fn ($option) => $option['method'] === PaymentMethod::Card)->values();
    }

    /** Lines with a quantity (blank lines from a bill are skipped), keyed by their index in $lines. */
    private function filledLines(): array
    {
        return array_filter($this->lines, fn ($line) => trim((string) $line['quantity']) !== '');
    }

    private function total(): string
    {
        $number = fn ($value) => is_numeric($value) ? (string) $value : '0';

        return Decimal::sum(array_map(
            fn ($line) => Decimal::round(Decimal::mul($number($line['quantity']), $number($line['unit_cost'])), 2),
            $this->filledLines(),
        ));
    }

    public function save(RecordPurchaseReturn $recorder): void
    {
        $this->authorize('suppliers.manage');
        $filled = $this->filledLines();

        $this->validate([
            'supplierId' => ['required', Rule::in(Supplier::query()->pluck('id')->map(fn ($id) => (string) $id))],
            'returnDate' => DateInput::rules(),
            'refundNow' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'paidVia' => ['nullable', Rule::in($this->refundOptions()->pluck('key'))],
            'refundReference' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:1000'],
            'lines.*.quantity' => ['nullable', 'numeric', 'gt:0', 'max:9999999'],
            'lines.*.unit_cost' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ], [
            'supplierId.required' => 'Choose the supplier.',
            'lines.*.quantity.gt' => 'Enter more than zero, or leave it blank.',
        ], ['refundNow' => 'refund', 'paidVia' => 'account', 'lines.*.quantity' => 'quantity', 'lines.*.unit_cost' => 'cost']);

        if ($filled === []) {
            throw ValidationException::withMessages(['lines' => $this->billId ? 'Enter how many of at least one item go back.' : 'Add at least one item.']);
        }

        $units = ProductUnit::query()->whereKey(collect($filled)->pluck('unit_id'))->get()->keyBy('id');
        foreach ($filled as $i => $line) {
            if (($units[$line['unit_id']] ?? null)?->variant_id !== $line['variant_id']) {
                throw ValidationException::withMessages(["lines.$i.unit_id" => 'Choose how this item goes back.']);
            }
        }

        $refund = is_numeric($this->refundNow) ? Decimal::round($this->refundNow, 2) : '0';
        if (Decimal::cmp($refund, $this->total()) > 0) {
            throw ValidationException::withMessages(['refundNow' => 'That’s more than the return is worth.']);
        }
        $option = $this->refundOptions()->firstWhere('key', $this->paidVia);
        $indexes = array_keys($filled);

        try {
            $return = $recorder->handle(
                Supplier::query()->findOrFail((int) $this->supplierId),
                DateInput::parse($this->returnDate),
                array_values(array_map(fn ($line) => [
                    'product_unit_id' => (int) $line['unit_id'],
                    'quantity' => (string) $line['quantity'],
                    'unit_cost' => (string) $line['unit_cost'],
                    'bill_item_id' => $line['bill_item_id'],
                ], $filled)),
                $this->billId ? PurchaseBill::query()->findOrFail($this->billId) : null,
                Decimal::isPositive($refund) && $option ? [
                    'amount' => $refund,
                    'account' => Account::query()->findOrFail($option['account_id']),
                    'method' => $option['method'],
                    'reference_no' => $this->refundReference,
                ] : null,
                $this->note,
            );
        } catch (ReturnExceedsBill $e) {
            $unit = $units[$filled[$indexes[$e->lineIndex]]['unit_id']];
            throw ValidationException::withMessages([
                "lines.{$indexes[$e->lineIndex]}.quantity" => 'Only '.qty(Decimal::div($e->returnable, $unit->factor)).' left on the bill to return.',
            ]);
        } catch (InsufficientStock $e) {
            $index = collect($filled)->search(fn ($line) => $line['variant_id'] === $e->variant->id);
            throw ValidationException::withMessages([
                $index === false ? 'lines' : "lines.$index.quantity" => 'Only '.qty($e->available).' in stock.',
            ]);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['lines' => $e->getMessage()]);
        }

        session()->flash('toast', ['message' => "Saved {$return->number}."]);
        $this->redirectRoute('shop.purchase-returns.show', ['purchaseReturn' => $return], navigate: true);
    }

    public function render(): View
    {
        $variants = ProductVariant::query()->with(['product.baseUnit', 'units.unit', 'stockLevels'])
            ->whereKey(collect($this->lines)->pluck('variant_id')->unique())->get()->keyBy('id');
        $billItems = $this->billId
            ? PurchaseBillItem::query()->where('purchase_bill_id', $this->billId)->get()->keyBy('id')
            : collect();
        $supplier = $this->supplierId !== '' ? Supplier::query()->find((int) $this->supplierId) : null;
        $total = $this->total();
        $refund = is_numeric($this->refundNow) ? $this->refundNow : '0';

        return view('livewire.shop.purchase-returns.create', [
            'variants' => $variants,
            'billItems' => $billItems,
            'bill' => $this->billId ? PurchaseBill::query()->find($this->billId) : null,
            'suppliers' => $this->billId ? collect() : Supplier::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'city']),
            'supplier' => $supplier,
            'total' => $total,
            'owedAfter' => $supplier ? Decimal::add(Decimal::sub($supplier->balance, $total), $refund) : null,
            'options' => $this->refundOptions(),
        ]);
    }
}
