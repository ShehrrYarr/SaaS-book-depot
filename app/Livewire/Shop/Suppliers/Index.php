<?php

namespace App\Livewire\Shop\Suppliers;

use App\Livewire\Concerns\WithTable;
use App\Livewire\Shop\Suppliers\Concerns\EditsSupplier;
use App\Models\Supplier;
use App\Support\Audit;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Suppliers and what the shop owes each (permission: suppliers.manage). */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Suppliers')]
class Index extends Component
{
    use EditsSupplier, WithTable;

    #[Url(except: false)]
    public bool $owed = false;

    protected function sortableColumns(): array
    {
        return ['name' => 'name', 'city' => 'city', 'balance' => 'balance', 'bills' => 'bills_count'];
    }

    public function updatedOwed(): void
    {
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        $this->authorize('suppliers.manage');
        $supplier = Supplier::query()->findOrFail($id);

        if ($supplier->ledgerEntries()->exists() || $supplier->bills()->exists() || $supplier->payments()->exists()) {
            $this->dispatch('toast', type: 'error', message: "{$supplier->name} has bills or an account history. Mark them inactive instead.");

            return;
        }

        Audit::record('supplier.deleted', "Deleted supplier {$supplier->name}", $supplier);
        $supplier->delete();
        $this->dispatch('toast', message: "Deleted {$supplier->name}.");
    }

    public function render(): View
    {
        $suppliers = Supplier::query()
            ->withCount(['bills' => fn ($q) => $q->notVoided()])
            ->when($this->owed, fn ($q) => $q->where('balance', '>', 0))
            ->when(trim($this->search) !== '', function ($query) {
                $term = $this->searchTerm();
                $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('contact_person', 'like', $term)
                    ->orWhere('phone', 'like', $term)->orWhere('city', 'like', $term));
            });

        return view('livewire.shop.suppliers.index', [
            'suppliers' => $this->applySorting($suppliers)->paginate(20),
            'payable' => (string) Supplier::query()->where('balance', '>', 0)->sum('balance'),
            'owedCount' => Supplier::query()->where('balance', '>', 0)->count(),
        ]);
    }
}
