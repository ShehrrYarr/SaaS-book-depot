<?php

namespace App\Livewire\Shop\SaleReturns;

use App\Models\SaleReturn;
use App\Models\User;
use App\Support\DateInput;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Goods customers brought back, newest first (own, or everyone's with sales.view-all). */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Customer returns')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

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

    private function user(): User
    {
        return Auth::guard('web')->user();
    }

    public function render(): View
    {
        $from = DateInput::parse($this->from);
        $to = DateInput::parse($this->to);

        $query = SaleReturn::query()
            ->when(! $this->user()->can('sales.view-all'), fn ($q) => $q->where('user_id', $this->user()->id))
            ->when($from, fn ($q) => $q->where('return_date', '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->where('return_date', '<=', $to->toDateString()))
            ->when(trim($this->search) !== '', function (Builder $query) {
                $like = '%'.addcslashes(trim($this->search), '%_\\').'%';
                $query->where(fn (Builder $q) => $q->where('number', 'like', $like)
                    ->orWhereHas('sale', fn (Builder $s) => $s->where('number', 'like', $like))
                    ->orWhereHas('customer', fn (Builder $c) => $c->where('name', 'like', $like)));
            });

        return view('livewire.shop.sale-returns.index', [
            'returns' => (clone $query)->with(['customer', 'user', 'sale', 'exchangeSale'])->latest('return_date')->latest('id')->paginate(25),
            'total' => (string) (clone $query)->notVoided()->sum('total'),
            'filtered' => $this->search !== '' || $this->from !== '' || $this->to !== '',
        ]);
    }
}
