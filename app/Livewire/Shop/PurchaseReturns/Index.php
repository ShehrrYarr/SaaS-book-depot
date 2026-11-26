<?php

namespace App\Livewire\Shop\PurchaseReturns;

use App\Models\PurchaseReturn;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Returns to suppliers, newest first (permission: suppliers.manage). */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Purchase returns')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $like = '%'.addcslashes(trim($this->search), '%_\\').'%';

        return view('livewire.shop.purchase-returns.index', [
            'returns' => PurchaseReturn::query()->with(['supplier', 'bill', 'user'])
                ->withSum(['payments as refund_total' => fn ($q) => $q->notVoided()], 'amount')
                ->when(trim($this->search) !== '', fn (Builder $query) => $query->where(fn (Builder $q) => $q
                    ->where('number', 'like', $like)->orWhere('note', 'like', $like)
                    ->orWhereHas('supplier', fn (Builder $s) => $s->where('name', 'like', $like))))
                ->latest('return_date')->latest('id')->paginate(25),
        ]);
    }
}
