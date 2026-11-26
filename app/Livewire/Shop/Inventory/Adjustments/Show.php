<?php

namespace App\Livewire\Shop\Inventory\Adjustments;

use App\Models\StockAdjustment;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** One adjustment or write-off and its lines (permission: stock.adjust). */
#[Layout('layouts::app', ['area' => 'shop'])]
class Show extends Component
{
    public StockAdjustment $adjustment;

    public function render(): View
    {
        $this->adjustment->load(['user', 'location', 'movements.variant.product.baseUnit']);

        return view('livewire.shop.inventory.adjustments.show', [
            'canSeeCost' => auth('web')->user()->can('products.view-cost'),
        ])->title($this->adjustment->number);
    }
}
