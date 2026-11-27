<?php

namespace App\Livewire\Shop\Orders;

use App\Models\SalesOrder;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Sales orders, newest first (permission: orders.manage). Open ones first by default. */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Sales orders')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: 'active')]
    public string $status = 'active';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $orders = SalesOrder::query()->with(['customer', 'user'])
            ->when($this->status === 'active', fn ($q) => $q->whereIn('status', ['open', 'partial']))
            ->when(! in_array($this->status, ['', 'active'], true), fn ($q) => $q->where('status', $this->status))
            ->when(trim($this->search) !== '', function (Builder $query) {
                $like = '%'.addcslashes(trim($this->search), '%_\\').'%';
                $query->where(fn (Builder $q) => $q->where('number', 'like', $like)->orWhereHas('customer', fn (Builder $c) => $c->where('name', 'like', $like)));
            })
            ->withSum(['payments as advance_total' => fn ($q) => $q->notVoided()->where('direction', 'in')], 'amount')
            ->latest('order_date')->latest('id')->paginate(25);

        return view('livewire.shop.orders.index', ['orders' => $orders]);
    }
}
