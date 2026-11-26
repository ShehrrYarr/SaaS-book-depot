<?php

namespace App\Livewire\Shop\Purchases;

use App\Models\PurchaseBill;
use App\Models\Supplier;
use App\Support\DateInput;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Purchase bills, newest first (permission: suppliers.manage). */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Purchase bills')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $supplier = '';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'supplier', 'from', 'to');
        $this->resetPage();
    }

    public function render(): View
    {
        $from = DateInput::parse($this->from);
        $to = DateInput::parse($this->to);

        $query = PurchaseBill::query()
            ->when($this->supplier !== '', fn ($q) => $q->where('supplier_id', (int) $this->supplier))
            ->when($from, fn ($q) => $q->where('bill_date', '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->where('bill_date', '<=', $to->toDateString()))
            ->when(trim($this->search) !== '', function (Builder $query) {
                $like = '%'.addcslashes(trim($this->search), '%_\\').'%';
                $query->where(fn (Builder $q) => $q->where('number', 'like', $like)->orWhere('supplier_invoice_no', 'like', $like)
                    ->orWhereHas('supplier', fn (Builder $s) => $s->where('name', 'like', $like)));
            });

        return view('livewire.shop.purchases.index', [
            'bills' => (clone $query)->with(['supplier', 'user'])
                ->withSum(['payments as paid_total' => fn ($q) => $q->notVoided()], 'amount')
                ->latest('bill_date')->latest('id')->paginate(25),
            'total' => (string) (clone $query)->notVoided()->sum('total'),
            'suppliers' => Supplier::query()->orderBy('name')->get(['id', 'name']),
            'filtered' => $this->search !== '' || $this->supplier !== '' || $this->from !== '' || $this->to !== '',
        ]);
    }
}
