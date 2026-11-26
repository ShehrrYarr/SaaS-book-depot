<?php

namespace App\Livewire\Shop\Suppliers;

use App\Livewire\Concerns\WithLedger;
use App\Livewire\Shop\Suppliers\Concerns\EditsSupplier;
use App\Models\PartyLedgerEntry;
use App\Models\Supplier;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** One supplier: details, what the shop owes, their account and recent bills (permission: suppliers.manage). */
#[Layout('layouts::app', ['area' => 'shop'])]
class Show extends Component
{
    use EditsSupplier, WithLedger;

    public Supplier $supplier;

    protected function supplierSaved(Supplier $supplier): void
    {
        $this->supplier->refresh();
    }

    public function render(): View
    {
        $ledger = $this->ledger(
            PartyLedgerEntry::query()->with('reference')
                ->where('party_type', $this->supplier->getMorphClass())->where('party_id', $this->supplier->id)
        );

        $bills = $this->supplier->bills()->notVoided();

        return view('livewire.shop.suppliers.show', [
            'ledger' => $ledger,
            'recentBills' => $this->supplier->bills()->latest('bill_date')->latest('id')->limit(5)->get(),
            'billsCount' => (clone $bills)->count(),
            'boughtThisYear' => (string) (clone $bills)->where('bill_date', '>=', today()->startOfYear()->toDateString())->sum('total'),
        ])->title($this->supplier->name);
    }
}
