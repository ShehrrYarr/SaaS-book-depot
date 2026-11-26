<?php

namespace App\Livewire\Shop\Inventory\Adjustments;

use App\Enums\AdjustmentReason;
use App\Livewire\Concerns\WithItemPicker;
use App\Models\ProductUnit;
use App\Models\ProductVariant;
use App\Services\Inventory\InsufficientStock;
use App\Services\Inventory\RecordAdjustment;
use App\Support\Decimal;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Add or remove stock by hand: opening stock, recounts, damaged or lost
 * items (permission: stock.adjust). Scanning an item again adds one more.
 */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('New stock adjustment')]
class Create extends Component
{
    use WithItemPicker;

    public string $direction = AdjustmentReason::IN;

    public string $reason = '';

    public string $note = '';

    /** @var list<array{key: string, variant_id: int, unit_id: int, quantity: string, unit_cost: string, note: string}> */
    public array $lines = [];

    public function mount(): void
    {
        $direction = request()->query('direction');
        $this->direction = in_array($direction, [AdjustmentReason::IN, AdjustmentReason::OUT], true) ? $direction : AdjustmentReason::IN;

        $reason = AdjustmentReason::tryFrom((string) request()->query('reason'));
        $this->reason = ($reason && $reason->allows($this->direction)) ? $reason->value : AdjustmentReason::for($this->direction)[0]->value;

        $query = ProductVariant::query()->with(['product', 'units.unit'])->where('is_active', true)
            ->whereHas('product', fn (Builder $p) => $p->where('track_stock', true)->where('is_active', true));

        if ($variantId = (int) request()->query('variant')) {
            $query->whereKey($variantId)->get()->each(fn ($variant) => $this->addLine($variant));
        } elseif ($productId = (int) request()->query('product')) {
            $query->where('product_id', $productId)->orderBy('sort_order')->get()->each(fn ($variant) => $this->addLine($variant, quantity: ''));
        }
    }

    protected function pickerScope(Builder $query): void
    {
        $query->where('products.track_stock', true);
    }

    protected function itemPicked(ProductVariant $variant, ?ProductUnit $unit = null): void
    {
        $unitId = $unit?->id ?? $variant->units->firstWhere('is_base', true)?->id;

        foreach ($this->lines as $i => $line) {
            if ($line['variant_id'] === $variant->id && $line['unit_id'] === $unitId) {
                $this->lines[$i]['quantity'] = Decimal::trim(Decimal::add(is_numeric($line['quantity']) ? $line['quantity'] : 0, 1));

                return;
            }
        }

        $this->addLine($variant, $unit);
    }

    private function addLine(ProductVariant $variant, ?ProductUnit $unit = null, string $quantity = '1'): void
    {
        $unit ??= $variant->units->firstWhere('is_base', true);

        if (! $unit) {
            return;
        }

        $this->lines[] = [
            'key' => Str::random(8),
            'variant_id' => $variant->id,
            'unit_id' => $unit->id,
            'quantity' => $quantity,
            'unit_cost' => $this->defaultCost($variant, $unit),
            'note' => '',
        ];
    }

    private function defaultCost(ProductVariant $variant, ProductUnit $unit): string
    {
        if (! $this->canSeeCost()) {
            return '';
        }

        $cost = $variant->cost_price ?? $variant->avg_cost;

        return Decimal::isPositive($cost) ? Decimal::trim(Decimal::round(Decimal::mul($cost, $unit->factor), 2)) : '';
    }

    public function updatedDirection(): void
    {
        if (! in_array($this->direction, [AdjustmentReason::IN, AdjustmentReason::OUT], true)) {
            $this->direction = AdjustmentReason::IN;
        }

        $reason = AdjustmentReason::tryFrom($this->reason);
        if (! $reason || ! $reason->allows($this->direction)) {
            $this->reason = AdjustmentReason::for($this->direction)[0]->value;
        }
    }

    /** Switching a line to another pack resets its cost to that pack's usual cost. */
    public function updatedLines(mixed $value, string $key): void
    {
        [$index, $field] = array_pad(explode('.', $key, 2), 2, null);

        if ($field !== 'unit_id' || ! isset($this->lines[$index])) {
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

    public function save(RecordAdjustment $recorder): void
    {
        $reasons = array_map(fn (AdjustmentReason $r) => $r->value, AdjustmentReason::for($this->direction));

        $this->validate([
            'direction' => ['required', Rule::in([AdjustmentReason::IN, AdjustmentReason::OUT])],
            'reason' => ['required', Rule::in($reasons)],
            'note' => ['nullable', 'string', 'max:1000'],
            'lines' => ['required', 'array', 'min:1', 'max:200'],
            'lines.*.unit_id' => ['required', 'integer'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'lines.*.unit_cost' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'lines.*.note' => ['nullable', 'string', 'max:255'],
        ], ['lines.required' => 'Add at least one item.', 'lines.*.quantity.gt' => 'Enter more than zero.'],
            ['lines.*.quantity' => 'quantity', 'lines.*.unit_cost' => 'cost', 'lines.*.note' => 'note']);

        // Each line's unit must still belong to its item.
        $units = ProductUnit::query()->whereKey(collect($this->lines)->pluck('unit_id'))->get()->keyBy('id');
        foreach ($this->lines as $i => $line) {
            if (($units[$line['unit_id']] ?? null)?->variant_id !== $line['variant_id']) {
                throw ValidationException::withMessages(["lines.$i.unit_id" => 'Choose how this item was counted.']);
            }
        }

        try {
            $adjustment = $recorder->handle(
                $this->direction,
                AdjustmentReason::from($this->reason),
                array_map(fn ($line) => [
                    'product_unit_id' => $line['unit_id'],
                    'quantity' => $line['quantity'],
                    'unit_cost' => $this->direction === AdjustmentReason::IN && $this->canSeeCost() ? $line['unit_cost'] : null,
                    'note' => $line['note'],
                ], $this->lines),
                $this->note,
            );
        } catch (InsufficientStock $e) {
            $index = collect($this->lines)->search(fn ($line) => $line['variant_id'] === $e->variant->id);
            throw ValidationException::withMessages([
                $index === false ? 'lines' : "lines.$index.quantity" => 'Only '.qty($e->available).' in stock. Negative stock is switched off in shop settings.',
            ]);
        }

        session()->flash('toast', ['message' => "Saved {$adjustment->number}."]);
        $this->redirectRoute('shop.adjustments.show', ['adjustment' => $adjustment], navigate: true);
    }

    private function canSeeCost(): bool
    {
        return (bool) Auth::guard('web')->user()?->can('products.view-cost');
    }

    public function render(): View
    {
        $variants = ProductVariant::query()->with(['product.baseUnit', 'units.unit', 'stockLevels'])
            ->whereKey(collect($this->lines)->pluck('variant_id')->unique())->get()->keyBy('id');

        return view('livewire.shop.inventory.adjustments.create', [
            'variants' => $variants,
            'reasons' => AdjustmentReason::for($this->direction),
            'canSeeCost' => $this->canSeeCost(),
            'isIncrease' => $this->direction === AdjustmentReason::IN,
            'selectedReason' => AdjustmentReason::tryFrom($this->reason),
        ]);
    }
}
