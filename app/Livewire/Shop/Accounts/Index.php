<?php

namespace App\Livewire\Shop\Accounts;

use App\Models\Account;
use App\Services\Money\SaveAccount;
use App\Support\Audit;
use App\Support\Decimal;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Cash in Hand and the shop's bank accounts with their balances
 * (permission: accounts.view; changes need accounts.manage).
 */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Accounts')]
class Index extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    /** Keys match App\Services\Money\SaveAccount's input. */
    public array $form = [];

    public function openForm(?int $id = null): void
    {
        $this->authorize('accounts.manage');
        $this->resetErrorBag();
        $this->editingId = null;
        $this->form = [
            'name' => '', 'bank_name' => '', 'account_title' => '', 'account_number' => '', 'card_machine' => '',
            'notes' => '', 'opening_balance' => '', 'is_active' => true,
        ];

        if ($id) {
            $account = Account::query()->findOrFail($id);
            $this->editingId = $account->id;
            $this->form = collect(['name', 'bank_name', 'account_title', 'account_number', 'card_machine', 'notes'])
                ->mapWithKeys(fn ($field) => [$field => (string) $account->{$field}])->all() + [
                    'opening_balance' => Decimal::isZero($account->opening_balance) ? '' : Decimal::trim($account->opening_balance),
                    'is_active' => $account->is_active,
                ];
        }

        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
    }

    public function save(SaveAccount $saver): void
    {
        $this->authorize('accounts.manage');
        $account = $this->editingId ? Account::query()->findOrFail($this->editingId) : null;
        $system = (bool) $account?->is_system;

        $fields = $system ? [] : [
            'name' => ['required', 'string', 'max:80', Rule::unique('accounts', 'name')->where('shop_id', CurrentShop::id())->ignore($this->editingId)],
            'bank_name' => ['nullable', 'string', 'max:80'],
            'account_title' => ['nullable', 'string', 'max:120'],
            'account_number' => ['nullable', 'string', 'max:40'],
            'card_machine' => ['nullable', 'string', 'max:60'],
            'is_active' => ['boolean'],
        ];
        $fields += [
            'notes' => ['nullable', 'string', 'max:1000'],
            'opening_balance' => ['nullable', 'numeric', 'min:-999999999', 'max:999999999'],
        ];

        $data = $this->validate(
            collect($fields)->mapWithKeys(fn ($rules, $key) => ["form.$key" => $rules])->all(),
            ['form.name.unique' => 'You already have an account with this name.'],
            collect($fields)->mapWithKeys(fn ($rules, $key) => ["form.$key" => str_replace('_', ' ', $key)])->all(),
        )['form'];

        if ($account && ! $system && $account->is_active && ! ($data['is_active'] ?? true) && ! Decimal::isZero($account->balance)) {
            $this->addError('form.is_active', 'Move its balance to another account before switching it off.');

            return;
        }

        $account = $saver->handle($account, $data);

        $this->dispatch('toast', message: "Saved {$account->name}.");
        $this->closeForm();
    }

    public function delete(int $id): void
    {
        $this->authorize('accounts.manage');
        $account = Account::query()->findOrFail($id);

        if ($account->is_system || $account->transactions()->exists()) {
            $this->dispatch('toast', type: 'error', message: $account->is_system
                ? 'Cash in Hand can’t be deleted.'
                : "{$account->name} has transactions. Switch it off instead.");

            return;
        }

        Audit::record('account.deleted', "Deleted account {$account->name}", $account);
        $account->delete();
        $this->dispatch('toast', message: "Deleted {$account->name}.");
    }

    public function render(): View
    {
        $accounts = Account::query()->ordered()->withCount('transactions')->get();
        $active = $accounts->where('is_active', true);

        return view('livewire.shop.accounts.index', [
            'accounts' => $accounts->sortByDesc('is_active')->values(),
            'cashTotal' => Decimal::sum($active->filter->isCash()->pluck('balance')),
            'bankTotal' => Decimal::sum($active->reject->isCash()->pluck('balance')),
            'canManage' => auth('web')->user()->can('accounts.manage'),
            'editing' => $this->editingId ? $accounts->firstWhere('id', $this->editingId) : null,
        ]);
    }
}
