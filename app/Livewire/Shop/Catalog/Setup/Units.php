<?php

namespace App\Livewire\Shop\Catalog\Setup;

use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Unit;
use App\Support\Decimal;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** Units of measure: base units (Piece, Sheet) and packs (Dozen, Box, Ream). */
class Units extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $shortName = '';

    public string $defaultFactor = '';

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $unit = Unit::query()->findOrFail($id);
        $this->resetForm();
        $this->editingId = $unit->id;
        $this->name = $unit->name;
        $this->shortName = $unit->short_name;
        $this->defaultFactor = $unit->default_factor !== null ? Decimal::trim($unit->default_factor) : '';
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function save(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:30', Rule::unique('units', 'name')->where('shop_id', CurrentShop::id())->ignore($this->editingId)],
            'shortName' => ['required', 'string', 'max:10'],
            'defaultFactor' => ['nullable', 'numeric', 'gt:1', 'max:100000'],
        ], ['name.unique' => 'There’s already a unit with this name.', 'defaultFactor.gt' => 'A pack holds more than one.'],
            ['shortName' => 'short name', 'defaultFactor' => 'usual pack size']);

        $values = [
            'name' => trim($this->name),
            'short_name' => trim($this->shortName),
            'default_factor' => $this->defaultFactor !== '' ? $this->defaultFactor : null,
        ];

        if ($this->editingId) {
            Unit::query()->findOrFail($this->editingId)->update($values);
        } else {
            Unit::create($values + ['sort_order' => (int) Unit::query()->max('sort_order') + 1]);
        }

        $this->dispatch('toast', message: "Saved “{$values['name']}”.");
        $this->closeForm();
    }

    public function delete(int $id): void
    {
        $unit = Unit::query()->findOrFail($id);

        if ($unit->isInUse()) {
            $this->dispatch('toast', type: 'error', message: "Items are sold in “{$unit->name}”, so it can’t be deleted.");

            return;
        }

        $unit->delete();
        $this->dispatch('toast', message: "Deleted “{$unit->name}”.");
    }

    private function resetForm(): void
    {
        $this->reset('editingId', 'name', 'shortName', 'defaultFactor');
        $this->resetErrorBag();
    }

    public function render(): View
    {
        $baseCounts = Product::query()->selectRaw('base_unit_id, COUNT(*) AS total')->groupBy('base_unit_id')->pluck('total', 'base_unit_id');
        $packCounts = ProductUnit::query()->where('is_base', false)->selectRaw('unit_id, COUNT(DISTINCT product_id) AS total')->groupBy('unit_id')->pluck('total', 'unit_id');

        return view('livewire.shop.catalog.setup.units', [
            'units' => Unit::query()->ordered()->get(),
            'baseCounts' => $baseCounts,
            'packCounts' => $packCounts,
        ]);
    }
}
