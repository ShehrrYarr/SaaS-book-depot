<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use App\Models\Shop;
use App\Support\ActivityKinds;
use App\Support\DateInput;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The platform's activity: Super Admin sign-ins, shops created, suspended or
 * extended, and everything done in support sessions. Shop staff's own
 * activity is on each shop's Activity log page, not here.
 */
#[Layout('layouts::app', ['area' => 'admin'])]
#[Title('Activity')]
class Activity extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $shop = '';

    #[Url(except: '')]
    public string $kind = '';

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
        $this->reset('search', 'shop', 'kind', 'from', 'to');
        $this->resetPage();
    }

    public function render(): View
    {
        $from = DateInput::parse($this->from);
        $to = DateInput::parse($this->to);

        $entries = AuditLog::query()->forPlatform()->with('shop:id,name,slug')
            ->when($this->shop === 'platform', fn (Builder $q) => $q->whereNull('shop_id'))
            ->when(ctype_digit($this->shop), fn (Builder $q) => $q->where('shop_id', (int) $this->shop))
            ->when($this->kind !== '', fn (Builder $q) => ActivityKinds::filter($q, $this->kind))
            ->when($from, fn (Builder $q) => $q->where('created_at', '>=', $from->copy()->startOfDay()))
            ->when($to, fn (Builder $q) => $q->where('created_at', '<=', $to->copy()->endOfDay()))
            ->when(trim($this->search) !== '', function (Builder $q) {
                $like = '%'.addcslashes(trim($this->search), '%_\\').'%';
                $q->where(fn (Builder $w) => $w->where('description', 'like', $like)->orWhere('actor_name', 'like', $like));
            })
            ->latest('id')
            ->paginate(30);

        return view('livewire.admin.activity', [
            'entries' => $entries,
            'kinds' => ActivityKinds::all(),
            'shops' => Shop::query()->orderBy('name')->get(['id', 'name']),
            'filtered' => $this->search !== '' || $this->shop !== '' || $this->kind !== '' || $this->from !== '' || $this->to !== '',
        ]);
    }
}
