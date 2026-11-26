<?php

namespace App\Livewire\Shop\Accounts;

use App\Livewire\Concerns\WithLedger;
use App\Models\Account;
use App\Models\AccountTransaction;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Every rupee in and out of one account, with running balances (permission: accounts.view). */
#[Layout('layouts::app', ['area' => 'shop'])]
class Show extends Component
{
    use WithLedger;

    public Account $account;

    public function render(): View
    {
        $ledger = $this->ledger(AccountTransaction::query()->with('reference')->where('account_id', $this->account->id), 30);

        return view('livewire.shop.accounts.show', [
            'ledger' => $ledger,
            'canManage' => auth('web')->user()->can('accounts.manage'),
        ])->title($this->account->name);
    }
}
