<?php

namespace App\Livewire\Admin\Shops;

use App\Enums\ShopStatus;
use App\Livewire\Concerns\WithTable;
use App\Models\Shop;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts::app', ['area' => 'admin'])]
#[Title('Shops')]
class Index extends Component
{
    use WithTable;

    private const FILTERS = ['', 'active', 'trial', 'suspended', 'expired', 'ending'];

    #[Url(except: '')]
    public string $status = '';

    protected function sortableColumns(): array
    {
        return [
            'created' => 'created_at',
            'name' => 'name',
            'city' => 'city',
            'expires' => 'expires_at',
            'staff' => 'users_count',
        ];
    }

    protected function defaultSort(): string
    {
        return 'created';
    }

    public function mount(): void
    {
        if ($this->sort === '') {
            $this->direction = 'desc';
        }
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $today = today()->toDateString();
        $status = in_array($this->status, self::FILTERS, true) ? $this->status : '';

        $shops = Shop::query()
            ->withCount('users')
            ->when(trim($this->search) !== '', function ($query) {
                $term = $this->searchTerm();
                $query->where(fn ($q) => $q->where('name', 'like', $term)
                    ->orWhere('slug', 'like', $term)
                    ->orWhere('city', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('email', 'like', $term));
            })
            ->when($status === 'active', fn ($q) => $q->where('status', ShopStatus::Active))
            ->when($status === 'trial', fn ($q) => $q->where('status', ShopStatus::Trial))
            ->when($status === 'suspended', fn ($q) => $q->where('status', ShopStatus::Suspended))
            ->when($status === 'expired', fn ($q) => $q->where('status', '!=', ShopStatus::Suspended)->whereDate('expires_at', '<', $today))
            ->when($status === 'ending', fn ($q) => $q->where('status', '!=', ShopStatus::Suspended)
                ->whereBetween('expires_at', [$today, today()->addDays(Shop::EXPIRY_WARNING_DAYS)->toDateString()]));

        return view('livewire.admin.shops.index', [
            'shops' => $this->applySorting($shops)->paginate(15),
            'filters' => [
                '' => 'All',
                'active' => 'Active',
                'trial' => 'Trial',
                'suspended' => 'Suspended',
                'expired' => 'Expired',
                'ending' => 'Ending soon',
            ],
        ]);
    }
}
