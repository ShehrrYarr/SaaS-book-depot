<?php

namespace App\Livewire\Shop\Customers;

use App\Enums\CustomerType;
use App\Livewire\Concerns\WithTable;
use App\Livewire\Shop\Customers\Concerns\EditsCustomer;
use App\Models\Customer;
use App\Support\Audit;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Customers and schools with what they owe (permission: customers.view;
 * changes need customers.manage). The Schools menu item opens it filtered
 * to schools.
 */
#[Layout('layouts::app', ['area' => 'shop'])]
class Index extends Component
{
    use EditsCustomer, WithTable;

    /** '' everyone · individual · school */
    #[Url(except: '')]
    public string $type = '';

    /** Only those who owe something. */
    #[Url(except: false)]
    public bool $owing = false;

    public function mount(): void
    {
        if (request()->routeIs('shop.schools.index') && $this->type === '') {
            $this->type = CustomerType::School->value;
        }
    }

    protected function sortableColumns(): array
    {
        return ['name' => 'name', 'city' => 'city', 'balance' => 'balance'];
    }

    public function updatedType(): void
    {
        $this->resetPage();
    }

    public function updatedOwing(): void
    {
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        $this->authorize('customers.manage');
        $customer = Customer::query()->listed()->findOrFail($id);

        if ($customer->ledgerEntries()->exists() || $customer->payments()->exists() || $customer->classSets()->exists()) {
            $this->dispatch('toast', type: 'error', message: "{$customer->name} has an account history or class sets. Mark them inactive instead.");

            return;
        }

        Audit::record("{$customer->kindLabel()}.deleted", "Deleted {$customer->kindLabel()} {$customer->name}", $customer);
        $customer->delete();
        $this->dispatch('toast', message: "Deleted {$customer->name}.");
    }

    public function render(): View
    {
        $type = CustomerType::tryFrom($this->type);

        $base = Customer::query()->listed()->when($type, fn ($q) => $q->where('type', $type->value));

        $customers = (clone $base)->withCount('classSets')
            ->when($this->owing, fn ($q) => $q->where('balance', '>', 0))
            ->when(trim($this->search) !== '', function ($query) {
                $term = $this->searchTerm();
                $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('contact_person', 'like', $term)
                    ->orWhere('phone', 'like', $term)->orWhere('city', 'like', $term));
            });

        $title = $type === CustomerType::School ? 'Schools' : 'Customers';

        return view('livewire.shop.customers.index', [
            'customers' => $this->applySorting($customers)->paginate(20),
            'receivable' => (string) (clone $base)->where('balance', '>', 0)->sum('balance'),
            'owingCount' => (clone $base)->where('balance', '>', 0)->count(),
            'pageTitle' => $title,
            'canManage' => auth('web')->user()->can('customers.manage'),
            'canReceive' => auth('web')->user()->can('payments.receive'),
        ])->title($title);
    }
}
