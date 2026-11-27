<?php

namespace App\Livewire\Shop\Sales;

use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use App\Support\DateInput;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Sales (invoices), newest first. Cashiers see the sales they made;
 * "See every cashier's sales" (sales.view-all) sees all of them.
 */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Sales')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $customer = '';

    #[Url(except: '')]
    public string $cashier = '';

    #[Url(except: '')]
    public string $shift = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    public function mount(): void
    {
        abort_unless($this->user()->canAny(['pos.access', 'sales.view-all']), 403);
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'customer', 'cashier', 'shift', 'status', 'from', 'to');
        $this->resetPage();
    }

    private function user(): User
    {
        return Auth::guard('web')->user();
    }

    public function render(): View
    {
        $all = $this->user()->can('sales.view-all');
        $from = DateInput::parse($this->from);
        $to = DateInput::parse($this->to);

        $query = Sale::query()
            ->when(! $all, fn ($q) => $q->where('user_id', $this->user()->id))
            ->when($all && $this->cashier !== '', fn ($q) => $q->where('user_id', (int) $this->cashier))
            ->when($this->customer !== '', fn ($q) => $q->where('customer_id', (int) $this->customer))
            ->when($this->shift !== '', fn ($q) => $q->where('shift_id', (int) $this->shift))
            ->when($from, fn ($q) => $q->where('sale_date', '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->where('sale_date', '<=', $to->toDateString()))
            ->when($this->status === 'credit', fn ($q) => $q->notVoided()->where('credit', '>', 0))
            ->when($this->status === 'returned', fn ($q) => $q->whereHas('returns', fn ($r) => $r->notVoided()))
            ->when($this->status === 'void', fn ($q) => $q->whereNotNull('voided_at'))
            ->when(trim($this->search) !== '', function (Builder $query) {
                $like = '%'.addcslashes(trim($this->search), '%_\\').'%';
                $query->where(fn (Builder $q) => $q->where('number', 'like', $like)
                    ->orWhereHas('customer', fn (Builder $c) => $c->where('name', 'like', $like)->orWhere('phone', 'like', $like)));
            });

        $customer = $this->customer !== '' ? Customer::query()->find((int) $this->customer) : null;

        return view('livewire.shop.sales.index', [
            'sales' => (clone $query)->with(['customer', 'user'])->withCount(['returns' => fn ($q) => $q->notVoided()])
                ->latest('sale_date')->latest('id')->paginate(25),
            'total' => (string) (clone $query)->notVoided()->sum('total'),
            'count' => (clone $query)->notVoided()->count(),
            'all' => $all,
            'cashiers' => $all ? User::query()->ofShop(CurrentShop::getOrFail())->orderBy('name')->get(['id', 'name']) : collect(),
            'customerName' => $customer?->name,
            'filtered' => collect([$this->search, $this->customer, $this->cashier, $this->shift, $this->status, $this->from, $this->to])->contains(fn ($value) => $value !== ''),
        ]);
    }
}
