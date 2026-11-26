<?php

namespace App\Livewire\Shop\Transfers;

use App\Livewire\Concerns\ConfirmsVoid;
use App\Models\Account;
use App\Models\Transfer;
use App\Services\Money\RecordTransfer;
use App\Support\DateInput;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Money moved between the shop's own accounts: cash deposited in the bank,
 * cash withdrawn, bank to bank (permission: accounts.view; recording and
 * voiding need accounts.manage). ?add=1&from=ID opens the form.
 */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Transfers')]
class Index extends Component
{
    use ConfirmsVoid, WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public bool $showForm = false;

    public string $fromAccountId = '';

    public string $toAccountId = '';

    public string $amount = '';

    public string $date = '';

    public string $note = '';

    public function mount(): void
    {
        if (request()->boolean('add') && auth('web')->user()->can('accounts.manage')) {
            $this->openForm((int) request()->query('from'));
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function openForm(int $from = 0): void
    {
        $this->authorize('accounts.manage');
        $this->resetErrorBag();
        $accounts = Account::query()->active()->ordered()->get();

        $fromAccount = $accounts->firstWhere('id', $from) ?? $accounts->first();
        $this->fromAccountId = (string) $fromAccount?->id;
        // Cash usually goes to the bank, and bank money to cash.
        $this->toAccountId = (string) $accounts->first(fn ($a) => $a->id !== $fromAccount?->id && $a->isCash() !== $fromAccount?->isCash())?->id
            ?: (string) $accounts->first(fn ($a) => $a->id !== $fromAccount?->id)?->id;
        $this->amount = '';
        $this->date = DateInput::today();
        $this->note = '';
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
    }

    public function save(RecordTransfer $recorder): void
    {
        $this->authorize('accounts.manage');
        $ids = Account::query()->active()->pluck('id')->map(fn ($id) => (string) $id)->all();

        $this->validate([
            'fromAccountId' => ['required', Rule::in($ids)],
            'toAccountId' => ['required', Rule::in($ids), 'different:fromAccountId'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'date' => DateInput::rules(),
            'note' => ['nullable', 'string', 'max:500'],
        ], ['toAccountId.different' => 'Choose a different account to move it to.'],
            ['fromAccountId' => 'from', 'toAccountId' => 'to']);

        try {
            $transfer = $recorder->handle(
                Account::query()->findOrFail((int) $this->fromAccountId),
                Account::query()->findOrFail((int) $this->toAccountId),
                $this->amount,
                DateInput::parse($this->date),
                $this->note,
            );
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['amount' => $e->getMessage()]);
        }

        $this->dispatch('toast', message: "Saved {$transfer->number}.");
        $this->closeForm();
    }

    protected function voidable(): Transfer
    {
        return Transfer::query()->findOrFail($this->voidingId);
    }

    protected function voidPermission(): string
    {
        return 'accounts.manage';
    }

    public function render(): View
    {
        $like = '%'.addcslashes(trim($this->search), '%_\\').'%';

        return view('livewire.shop.transfers.index', [
            'transfers' => Transfer::query()->with(['fromAccount', 'toAccount', 'user'])
                ->when(trim($this->search) !== '', fn ($q) => $q->where(fn ($w) => $w->where('number', 'like', $like)->orWhere('note', 'like', $like)))
                ->latest('transfer_date')->latest('id')->paginate(25),
            'accounts' => Account::query()->active()->ordered()->get(),
            'canManage' => auth('web')->user()->can('accounts.manage'),
            'voiding' => $this->showVoid && $this->voidingId ? Transfer::query()->find($this->voidingId) : null,
        ]);
    }
}
