<?php

namespace App\Livewire\Shop\Customers;

use App\Livewire\Concerns\WithLedger;
use App\Livewire\Shop\Customers\Concerns\EditsCustomer;
use App\Models\Customer;
use App\Models\PartyLedgerEntry;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** One customer or school: details, balance and their account (permission: customers.view). */
#[Layout('layouts::app', ['area' => 'shop'])]
class Show extends Component
{
    use EditsCustomer, WithLedger;

    public Customer $customer;

    public function mount(): void
    {
        abort_if($this->customer->is_walk_in, 404);
    }

    protected function customerSaved(Customer $customer): void
    {
        $this->customer->refresh();
    }

    public function render(): View
    {
        $user = auth('web')->user();

        $ledger = $this->ledger(
            PartyLedgerEntry::query()->with('reference')
                ->where('party_type', $this->customer->getMorphClass())->where('party_id', $this->customer->id)
        );

        return view('livewire.shop.customers.show', [
            'ledger' => $ledger,
            'classSetsCount' => $this->customer->isSchool() ? $this->customer->classSets()->count() : 0,
            'canManage' => $user->can('customers.manage'),
            'canReceive' => $user->can('payments.receive'),
            'canRefund' => $user->can('payments.receive') && $user->can('accounts.manage'),
        ])->title($this->customer->name);
    }
}
