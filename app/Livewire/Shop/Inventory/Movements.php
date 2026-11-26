<?php

namespace App\Livewire\Shop\Inventory;

use App\Enums\StockMovementType;
use App\Models\StockMovement;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** The stock ledger: every stock movement, newest first (permission: products.view). */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Stock history')]
class Movements extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $type = '';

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
        $this->reset('search', 'type', 'from', 'to');
        $this->resetPage();
    }

    private function date(string $value): ?Carbon
    {
        try {
            return $value !== '' ? Carbon::createFromFormat('d/m/Y', $value) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function render(): View
    {
        $from = $this->date($this->from);
        $to = $this->date($this->to);

        $movements = StockMovement::query()
            ->with(['variant.product.baseUnit', 'user', 'reference'])
            ->when($this->type !== '' && StockMovementType::tryFrom($this->type), fn ($q) => $q->where('type', $this->type))
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from->copy()->startOfDay()))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to->copy()->endOfDay()))
            ->when(trim($this->search) !== '', function (Builder $query) {
                foreach (preg_split('/\s+/u', trim($this->search), -1, PREG_SPLIT_NO_EMPTY) as $word) {
                    $like = '%'.addcslashes($word, '%_\\').'%';
                    $query->whereHas('variant', fn (Builder $v) => $v->where(fn (Builder $q) => $q
                        ->where('sku', 'like', $like)->orWhere('option1', 'like', $like)->orWhere('option2', 'like', $like)
                        ->orWhereHas('product', fn (Builder $p) => $p->where('name', 'like', $like))));
                }
            })
            ->latest('id')
            ->paginate(25);

        return view('livewire.shop.inventory.movements', [
            'movements' => $movements,
            'types' => StockMovementType::cases(),
            'canSeeCost' => auth('web')->user()->can('products.view-cost'),
            'filtered' => $this->search !== '' || $this->type !== '' || $this->from !== '' || $this->to !== '',
        ]);
    }
}
