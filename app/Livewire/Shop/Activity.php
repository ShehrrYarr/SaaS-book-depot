<?php

namespace App\Livewire\Shop;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Product;
use App\Models\PurchaseBill;
use App\Models\PurchaseReturn;
use App\Models\Quotation;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\SalesOrder;
use App\Models\Shift;
use App\Models\StockAdjustment;
use App\Models\Supplier;
use App\Models\Transfer;
use App\Models\User;
use App\Support\ActivityKinds;
use App\Support\DateInput;
use App\Support\DocumentLinks;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The shop's activity log (permission: audit.view): voids, discounts, price
 * changes, PIN approvals, stock adjustments, payments, staff and role
 * changes, sign-ins and Super Admin support sessions, newest first.
 */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Activity log')]
class Activity extends Component
{
    use WithPagination;

    /** Where a subject type's page is, when the viewer may open it. */
    private const SUBJECTS = [
        'Sale' => Sale::class, 'SaleReturn' => SaleReturn::class, 'Payment' => Payment::class, 'Transfer' => Transfer::class,
        'Expense' => Expense::class, 'PurchaseBill' => PurchaseBill::class, 'PurchaseReturn' => PurchaseReturn::class,
        'StockAdjustment' => StockAdjustment::class, 'SalesOrder' => SalesOrder::class, 'Quotation' => Quotation::class,
        'Shift' => Shift::class, 'Product' => Product::class, 'Customer' => Customer::class, 'Supplier' => Supplier::class,
    ];

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $kind = '';

    /** "u{id}" for a staff member, "support" for Super Admin support sessions. */
    #[Url(except: '')]
    public string $who = '';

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
        $this->reset('search', 'kind', 'who', 'from', 'to');
        $this->resetPage();
    }

    public function render(): View
    {
        $from = DateInput::parse($this->from);
        $to = DateInput::parse($this->to);
        $staffId = preg_match('/^u(\d+)$/', $this->who, $match) === 1 ? (int) $match[1] : null;

        $entries = AuditLog::query()
            ->where('shop_id', CurrentShop::id())
            ->when($this->kind !== '', fn (Builder $q) => ActivityKinds::filter($q, $this->kind))
            ->when($this->who === 'support', fn (Builder $q) => $q->where('actor_type', 'admin'))
            ->when($staffId !== null, fn (Builder $q) => $q->where('actor_type', 'user')->where('actor_id', $staffId))
            ->when($from, fn (Builder $q) => $q->where('created_at', '>=', $from->copy()->startOfDay()))
            ->when($to, fn (Builder $q) => $q->where('created_at', '<=', $to->copy()->endOfDay()))
            ->when(trim($this->search) !== '', function (Builder $q) {
                $like = '%'.addcslashes(trim($this->search), '%_\\').'%';
                $q->where(fn (Builder $w) => $w->where('description', 'like', $like)->orWhere('actor_name', 'like', $like));
            })
            ->latest('id')
            ->paginate(30);

        return view('livewire.shop.activity', [
            'entries' => $entries,
            'links' => $this->links(collect($entries->items())),
            'kinds' => ActivityKinds::all(),
            'staff' => User::query()->ofShop(CurrentShop::getOrFail())->orderBy('name')->get(['id', 'name']),
            'filtered' => $this->search !== '' || $this->kind !== '' || $this->who !== '' || $this->from !== '' || $this->to !== '',
        ]);
    }

    /**
     * Links to each entry's document, product or party, where the viewer may
     * open it. One query per type on the page.
     *
     * @param  Collection<int, AuditLog>  $entries
     * @return array<string, string>
     */
    private function links(Collection $entries): array
    {
        $user = Auth::guard('web')->user();
        $links = [];

        foreach ($entries->whereNotNull('subject_id')->groupBy('subject_type') as $type => $group) {
            $class = self::SUBJECTS[$type] ?? null;
            if ($class === null) {
                continue;
            }

            foreach ($class::query()->whereKey($group->pluck('subject_id')->unique()->all())->get() as $model) {
                $url = match (true) {
                    $model instanceof Product => $user->can('products.view') ? route('shop.products.show', $model) : null,
                    $model instanceof Customer => ! $model->is_walk_in && $user->can('customers.view') ? route('shop.customers.show', $model) : null,
                    $model instanceof Supplier => $user->can('suppliers.manage') ? route('shop.suppliers.show', $model) : null,
                    default => DocumentLinks::url($model),
                };
                if ($url) {
                    $links[$type.':'.$model->getKey()] = $url;
                }
            }
        }

        return $links;
    }
}
