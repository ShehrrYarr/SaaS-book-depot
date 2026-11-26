<?php

namespace App\Livewire\Shop\Expenses;

use App\Livewire\Concerns\ConfirmsVoid;
use App\Models\Account;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\Money\RecordExpense;
use App\Support\Audit;
use App\Support\DateInput;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Running costs paid from Cash in Hand or a bank (permission: accounts.view;
 * recording, voiding and categories need accounts.manage). ?add=1&account=ID
 * opens the form.
 */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Expenses')]
class Index extends Component
{
    use ConfirmsVoid, WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $category = '';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    // Add expense
    public bool $showForm = false;

    public string $categoryId = '';

    public string $accountId = '';

    public string $amount = '';

    public string $date = '';

    public string $paidTo = '';

    public string $note = '';

    // Categories
    public bool $showCategories = false;

    public string $newCategory = '';

    public ?int $editingCategoryId = null;

    public string $editingCategoryName = '';

    public function mount(): void
    {
        if (request()->boolean('add') && auth('web')->user()->can('accounts.manage')) {
            $this->openForm((int) request()->query('account'));
        }
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'category', 'from', 'to'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'category', 'from', 'to');
        $this->resetPage();
    }

    public function openForm(int $account = 0): void
    {
        $this->authorize('accounts.manage');
        $this->resetErrorBag();
        $accounts = Account::query()->active()->ordered()->get();
        $this->accountId = (string) ($accounts->firstWhere('id', $account) ?? $accounts->first())?->id;
        $this->categoryId = '';
        $this->amount = '';
        $this->date = DateInput::today();
        $this->paidTo = '';
        $this->note = '';
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
    }

    public function save(RecordExpense $recorder): void
    {
        $this->authorize('accounts.manage');

        $this->validate([
            'categoryId' => ['required', Rule::in(ExpenseCategory::query()->where('is_active', true)->pluck('id')->map(fn ($id) => (string) $id))],
            'accountId' => ['required', Rule::in(Account::query()->active()->pluck('id')->map(fn ($id) => (string) $id))],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'date' => DateInput::rules(),
            'paidTo' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:500'],
        ], ['categoryId.required' => 'Choose what it was for.'], ['categoryId' => 'category', 'accountId' => 'account', 'paidTo' => 'paid to']);

        try {
            $expense = $recorder->handle(
                ExpenseCategory::query()->findOrFail((int) $this->categoryId),
                Account::query()->findOrFail((int) $this->accountId),
                $this->amount,
                DateInput::parse($this->date),
                $this->paidTo,
                $this->note,
            );
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['amount' => $e->getMessage()]);
        }

        $this->dispatch('toast', message: "Saved {$expense->number}.");
        $this->closeForm();
    }

    protected function voidable(): Expense
    {
        return Expense::query()->findOrFail($this->voidingId);
    }

    protected function voidPermission(): string
    {
        return 'accounts.manage';
    }

    // Categories --------------------------------------------------------

    public function openCategories(): void
    {
        $this->authorize('accounts.manage');
        $this->reset('newCategory', 'editingCategoryId', 'editingCategoryName');
        $this->resetErrorBag();
        $this->showCategories = true;
    }

    public function closeCategories(): void
    {
        $this->showCategories = false;
    }

    public function addCategory(): void
    {
        $this->authorize('accounts.manage');
        $this->validate(['newCategory' => ['required', 'string', 'max:80', Rule::unique('expense_categories', 'name')->where('shop_id', CurrentShop::id())]],
            ['newCategory.unique' => 'That category already exists.'], ['newCategory' => 'name']);

        $category = ExpenseCategory::create(['name' => trim($this->newCategory), 'sort_order' => (int) ExpenseCategory::query()->max('sort_order') + 1]);
        Audit::record('expense_category.created', "Added expense category {$category->name}", $category);
        $this->newCategory = '';
    }

    public function editCategory(int $id): void
    {
        $category = ExpenseCategory::query()->findOrFail($id);
        $this->editingCategoryId = $category->id;
        $this->editingCategoryName = $category->name;
        $this->resetErrorBag();
    }

    public function saveCategory(): void
    {
        $this->authorize('accounts.manage');
        $category = ExpenseCategory::query()->findOrFail($this->editingCategoryId);
        $this->validate(['editingCategoryName' => ['required', 'string', 'max:80',
            Rule::unique('expense_categories', 'name')->where('shop_id', CurrentShop::id())->ignore($category->id)]],
            ['editingCategoryName.unique' => 'That category already exists.'], ['editingCategoryName' => 'name']);

        $category->update(['name' => trim($this->editingCategoryName)]);
        $this->reset('editingCategoryId', 'editingCategoryName');
    }

    public function toggleCategory(int $id): void
    {
        $this->authorize('accounts.manage');
        $category = ExpenseCategory::query()->findOrFail($id);
        $category->update(['is_active' => ! $category->is_active]);
    }

    public function deleteCategory(int $id): void
    {
        $this->authorize('accounts.manage');
        $category = ExpenseCategory::query()->withCount('expenses')->findOrFail($id);

        if ($category->expenses_count) {
            $this->dispatch('toast', type: 'error', message: "{$category->name} has expenses. Switch it off instead.");

            return;
        }

        Audit::record('expense_category.deleted', "Deleted expense category {$category->name}", $category);
        $category->delete();
    }

    public function render(): View
    {
        $from = DateInput::parse($this->from);
        $to = DateInput::parse($this->to);

        $query = Expense::query()
            ->when($this->category !== '', fn ($q) => $q->where('expense_category_id', (int) $this->category))
            ->when($from, fn ($q) => $q->where('expense_date', '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->where('expense_date', '<=', $to->toDateString()))
            ->when(trim($this->search) !== '', function (Builder $query) {
                $like = '%'.addcslashes(trim($this->search), '%_\\').'%';
                $query->where(fn (Builder $q) => $q->where('number', 'like', $like)->orWhere('paid_to', 'like', $like)->orWhere('note', 'like', $like));
            });

        $filtered = $this->search !== '' || $this->category !== '' || $this->from !== '' || $this->to !== '';

        return view('livewire.shop.expenses.index', [
            'expenses' => (clone $query)->with(['category', 'account', 'user'])->latest('expense_date')->latest('id')->paginate(25),
            'total' => (string) (clone $query)->notVoided()->sum('amount'),
            'thisMonth' => (string) Expense::query()->notVoided()->where('expense_date', '>=', today()->startOfMonth()->toDateString())->sum('amount'),
            'filtered' => $filtered,
            'categories' => ExpenseCategory::query()->ordered()->withCount('expenses')->get(),
            'accounts' => Account::query()->active()->ordered()->get(),
            'canManage' => auth('web')->user()->can('accounts.manage'),
            'voiding' => $this->showVoid && $this->voidingId ? Expense::query()->with('account')->find($this->voidingId) : null,
        ]);
    }
}
