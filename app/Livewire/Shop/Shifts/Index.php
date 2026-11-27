<?php

namespace App\Livewire\Shop\Shifts;

use App\Models\Shift;
use App\Models\User;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Cashiers' shifts, newest first. Cashiers see their own; "View and close
 * other cashiers' shifts" (shifts.manage) sees everyone's.
 */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Shifts')]
class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $cashier = '';

    public function mount(): void
    {
        abort_unless($this->user()->canAny(['pos.access', 'shifts.manage']), 403);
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
        $manage = $this->user()->can('shifts.manage');

        $shifts = Shift::query()->with(['user', 'closedBy'])
            ->when(! $manage, fn ($q) => $q->where('user_id', $this->user()->id))
            ->when($manage && $this->cashier !== '', fn ($q) => $q->where('user_id', (int) $this->cashier))
            ->when($this->status === 'open', fn ($q) => $q->whereNull('closed_at'))
            ->when($this->status === 'closed', fn ($q) => $q->whereNotNull('closed_at'))
            ->withCount(['sales' => fn ($q) => $q->notVoided()])
            ->withSum(['sales as sales_total' => fn ($q) => $q->notVoided()], 'total')
            ->latest('opened_at')->latest('id')->paginate(25);

        return view('livewire.shop.shifts.index', [
            'shifts' => $shifts,
            'manage' => $manage,
            'cashiers' => $manage ? User::query()->ofShop(CurrentShop::getOrFail())->orderBy('name')->get(['id', 'name']) : collect(),
            'myOpen' => Shift::openFor($this->user()),
        ]);
    }
}
