<?php

namespace App\Livewire\Shop\Inventory\Adjustments;

use App\Enums\AdjustmentReason;
use App\Models\StockAdjustment;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Stock adjustments and write-offs (permission: stock.adjust). */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Stock adjustments')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    /** '' all · in · out · write_off */
    #[Url(as: 'kind', except: '')]
    public string $kind = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $writeOffs = array_map(fn (AdjustmentReason $r) => $r->value, array_filter(AdjustmentReason::cases(), fn ($r) => $r->isWriteOff()));

        $adjustments = StockAdjustment::query()->with('user')
            ->when(trim($this->search) !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('number', 'like', '%'.addcslashes(trim($this->search), '%_\\').'%')
                ->orWhere('note', 'like', '%'.addcslashes(trim($this->search), '%_\\').'%')))
            ->when($this->kind === 'in', fn ($q) => $q->where('direction', AdjustmentReason::IN))
            ->when($this->kind === 'out', fn ($q) => $q->where('direction', AdjustmentReason::OUT)->whereNotIn('reason', $writeOffs))
            ->when($this->kind === 'write_off', fn ($q) => $q->whereIn('reason', $writeOffs))
            ->latest('id')
            ->paginate(20);

        return view('livewire.shop.inventory.adjustments.index', [
            'adjustments' => $adjustments,
            'canSeeCost' => auth('web')->user()->can('products.view-cost'),
        ]);
    }
}
