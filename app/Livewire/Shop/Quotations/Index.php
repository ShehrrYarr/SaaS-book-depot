<?php

namespace App\Livewire\Shop\Quotations;

use App\Models\Quotation;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Quotations, newest first (permission: orders.manage). */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Quotations')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $quotations = Quotation::query()->with(['customer', 'user', 'salesOrder'])
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when(trim($this->search) !== '', function (Builder $query) {
                $like = '%'.addcslashes(trim($this->search), '%_\\').'%';
                $query->where(fn (Builder $q) => $q->where('number', 'like', $like)->orWhereHas('customer', fn (Builder $c) => $c->where('name', 'like', $like)));
            })
            ->latest('quote_date')->latest('id')->paginate(25);

        return view('livewire.shop.quotations.index', ['quotations' => $quotations]);
    }
}
