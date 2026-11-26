<?php

namespace App\Livewire\Shop\Payments;

use App\Models\Payment;
use App\Support\DateInput;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Payments received from customers and schools (customers.view or
 * payments.receive), or payments to suppliers (suppliers.manage), refunds
 * included, newest first.
 */
#[Layout('layouts::app', ['area' => 'shop'])]
class Index extends Component
{
    use WithPagination;

    /** customer | supplier (fixed by the route) */
    #[Locked]
    public string $kind = 'customer';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    public function mount(string $kind): void
    {
        $this->kind = $kind;
        $user = auth('web')->user();
        abort_unless($kind === 'supplier' ? $user->can('suppliers.manage') : $user->canAny(['customers.view', 'payments.receive']), 403);
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'from', 'to');
        $this->resetPage();
    }

    public function render(): View
    {
        $from = DateInput::parse($this->from);
        $to = DateInput::parse($this->to);

        $query = Payment::query()
            ->where('party_type', $this->kind === 'supplier' ? 'supplier' : 'customer')
            ->when($from, fn ($q) => $q->where('payment_date', '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->where('payment_date', '<=', $to->toDateString()))
            ->when(trim($this->search) !== '', function (Builder $query) {
                $like = '%'.addcslashes(trim($this->search), '%_\\').'%';
                $query->where(fn (Builder $q) => $q->where('number', 'like', $like)->orWhere('reference_no', 'like', $like)
                    ->orWhereHasMorph('party', $this->kind === 'supplier' ? ['supplier'] : ['customer'], fn (Builder $p) => $p->where('name', 'like', $like)));
            });

        $usual = $this->kind === 'supplier' ? Payment::OUT : Payment::IN;
        $totals = (clone $query)->notVoided()->selectRaw('direction, SUM(amount) AS total')->groupBy('direction')->pluck('total', 'direction');
        $isSupplier = $this->kind === 'supplier';
        $title = $isSupplier ? 'Supplier payments' : 'Payments received';

        return view('livewire.shop.payments.index', [
            'payments' => (clone $query)->with(['party', 'account', 'user'])->latest('payment_date')->latest('id')->paginate(25),
            'paidTotal' => (string) ($totals[$usual] ?? '0'),
            'refundTotal' => (string) ($totals[$usual === Payment::IN ? Payment::OUT : Payment::IN] ?? '0'),
            'filtered' => $this->search !== '' || $this->from !== '' || $this->to !== '',
            'isSupplier' => $isSupplier,
            'pageTitle' => $title,
            'canCreate' => auth('web')->user()->can($isSupplier ? 'suppliers.manage' : 'payments.receive'),
        ])->title($title);
    }
}
