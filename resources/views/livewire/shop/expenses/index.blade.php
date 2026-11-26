<div>
    <x-page-header title="Expenses" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Expenses' => null]">
        <x-slot:actions>
            @if ($canManage)
                <button type="button" class="btn btn-sm btn-light" wire:click="openCategories"><i class="ri-price-tag-3-line me-1"></i>Categories</button>
                <button type="button" class="btn btn-sm btn-primary" wire:click="openForm"><i class="ri-add-line me-1"></i>Add expense</button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4 mb-1">
        <div class="col-sm-6 col-xl-3"><x-stat-card label="This month" :value="money($thisMonth)" icon="ri-calendar-2-line" color="danger" /></div>
        @if ($filtered)
            <div class="col-sm-6 col-xl-3"><x-stat-card label="Matching the filters" :value="money($total)" icon="ri-filter-3-line" color="secondary" /></div>
        @endif
    </div>

    <div class="card">
        <div class="card-header hstack flex-wrap gap-3">
            <div class="form-icon flex-grow-1" style="max-width: 20rem">
                <input type="search" class="form-control form-control-icon" placeholder="Search number, paid to or note" aria-label="Search expenses" wire:model.live.debounce.300ms="search">
                <i class="ri-search-2-line text-muted"></i>
            </div>
            <select class="form-select w-auto" wire:model.live="category" aria-label="Filter by category">
                <option value="">All categories</option>
                @foreach ($categories as $option)
                    <option value="{{ $option->id }}">{{ $option->name }}</option>
                @endforeach
            </select>
            <div wire:ignore x-data="datePicker()" style="width: 9.5rem">
                <input type="text" class="form-control" placeholder="From dd/mm/yyyy" aria-label="From date" autocomplete="off" data-date-filter wire:model.live="from">
            </div>
            <div wire:ignore x-data="datePicker()" style="width: 9.5rem">
                <input type="text" class="form-control" placeholder="To dd/mm/yyyy" aria-label="To date" autocomplete="off" data-date-filter wire:model.live="to">
            </div>
            @if ($filtered)
                <button type="button" class="btn btn-link btn-sm text-decoration-none" wire:click="clearFilters"
                        x-on:click="$el.closest('.card-header').querySelectorAll('[data-date-filter]').forEach(input => input.value = '')">Clear filters</button>
            @endif
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="fs-13">
                            <th scope="col" class="ps-4">Number</th>
                            <th scope="col">Date</th>
                            <th scope="col">For</th>
                            <th scope="col">Paid from</th>
                            <th scope="col" class="text-end">Amount</th>
                            <th scope="col">By</th>
                            <th scope="col" class="pe-4"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody wire:loading.class="opacity-50">
                        @forelse ($expenses as $expense)
                            <tr wire:key="expense-{{ $expense->id }}" @class(['fs-13', 'text-muted' => $expense->isVoided()])>
                                <td class="ps-4">
                                    <span class="fw-semibold font-monospace">{{ $expense->number }}</span>
                                    @if ($expense->isVoided())
                                        <span class="badge bg-danger-subtle text-danger ms-1" x-tooltip="@js('Voided: '.$expense->void_reason)">Void</span>
                                    @endif
                                </td>
                                <td class="text-nowrap">{{ $expense->expense_date->format('j M Y') }}</td>
                                <td>
                                    <span class="fw-semibold">{{ $expense->category->name }}</span>
                                    @if ($expense->paid_to) <span class="text-muted">· {{ $expense->paid_to }}</span> @endif
                                    @if ($expense->note) <div class="text-muted fs-12">{{ $expense->note }}</div> @endif
                                </td>
                                <td><a href="{{ route('shop.accounts.show', $expense->account) }}" wire:navigate class="text-body">{{ $expense->account->name }}</a></td>
                                <td @class(['text-end text-nowrap fw-semibold', 'text-decoration-line-through' => $expense->isVoided()])>{{ money($expense->amount) }}</td>
                                <td class="text-muted">{{ $expense->user?->name ?? 'System' }}</td>
                                <td class="pe-4 text-end">
                                    @if ($canManage && ! $expense->isVoided())
                                        <button type="button" class="btn btn-sm btn-light text-danger" wire:click="confirmVoid({{ $expense->id }})" x-tooltip="'Void'" aria-label="Void {{ $expense->number }}"><i class="ri-close-circle-line"></i></button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-6">{{ $filtered ? 'No expenses match these filters.' : 'No expenses yet. Record rent, bills, wages and other running costs here.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($expenses->hasPages())
            <div class="card-footer">{{ $expenses->links() }}</div>
        @endif
    </div>

    @if ($showForm)
        <x-modal title="Add expense" close="closeForm">
            <form wire:submit="save" novalidate>
                <div class="modal-body">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label" for="f-categoryId">For<span class="text-danger ms-1">*</span></label>
                            <select id="f-categoryId" wire:model="categoryId" @class(['form-select', 'is-invalid' => $errors->has('categoryId')])>
                                <option value="">Choose…</option>
                                @foreach ($categories->where('is_active', true) as $option)
                                    <option value="{{ $option->id }}">{{ $option->name }}</option>
                                @endforeach
                            </select>
                            @error('categoryId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6"><x-form.input name="amount" label="Amount" prefix="Rs." inputmode="decimal" required /></div>
                        <div class="col-md-6">
                            <label class="form-label" for="f-accountId">Paid from<span class="text-danger ms-1">*</span></label>
                            <select id="f-accountId" wire:model="accountId" @class(['form-select', 'is-invalid' => $errors->has('accountId')])>
                                @foreach ($accounts as $account)
                                    <option value="{{ $account->id }}">{{ $account->name }} ({{ money($account->balance) }})</option>
                                @endforeach
                            </select>
                            @error('accountId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6"><x-form.date name="date" label="Date" required /></div>
                        <div class="col-md-6"><x-form.input name="paidTo" label="Paid to" maxlength="120" placeholder="e.g. K-Electric, landlord" /></div>
                        <div class="col-md-6"><x-form.input name="note" label="Note" maxlength="500" /></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" wire:click="closeForm">Cancel</button>
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">Save expense</button>
                </div>
            </form>
        </x-modal>
    @endif

    @if ($showCategories)
        <x-modal title="Expense categories" close="closeCategories">
            <div class="modal-body">
                <form wire:submit="addCategory" class="hstack gap-2 mb-3" novalidate>
                    <div class="flex-grow-1">
                        <input type="text" wire:model="newCategory" maxlength="80" placeholder="New category" aria-label="New category"
                               @class(['form-control', 'is-invalid' => $errors->has('newCategory')])>
                        @error('newCategory') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <button type="submit" class="btn btn-primary align-self-start">Add</button>
                </form>
                <ul class="list-group">
                    @foreach ($categories as $option)
                        <li class="list-group-item hstack gap-2" wire:key="category-{{ $option->id }}">
                            @if ($editingCategoryId === $option->id)
                                <form wire:submit="saveCategory" class="hstack gap-2 flex-grow-1" novalidate>
                                    <div class="flex-grow-1">
                                        <input type="text" wire:model="editingCategoryName" maxlength="80" aria-label="Category name"
                                               @class(['form-control form-control-sm', 'is-invalid' => $errors->has('editingCategoryName')])>
                                        @error('editingCategoryName') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-primary align-self-start">Save</button>
                                </form>
                            @else
                                <span @class(['flex-grow-1', 'text-muted text-decoration-line-through' => ! $option->is_active])>{{ $option->name }}</span>
                                <span class="text-muted fs-12">{{ $option->expenses_count }}</span>
                                <button type="button" class="btn btn-sm btn-light" wire:click="editCategory({{ $option->id }})" aria-label="Rename" x-tooltip="'Rename'"><i class="ri-pencil-line"></i></button>
                                <button type="button" class="btn btn-sm btn-light" wire:click="toggleCategory({{ $option->id }})" aria-label="{{ $option->is_active ? 'Switch off' : 'Switch on' }}" x-tooltip="@js($option->is_active ? 'Switch off' : 'Switch on')">
                                    <i class="{{ $option->is_active ? 'ri-eye-off-line' : 'ri-eye-line' }}"></i>
                                </button>
                                @unless ($option->expenses_count)
                                    <button type="button" class="btn btn-sm btn-light text-danger" wire:click="deleteCategory({{ $option->id }})" aria-label="Delete" x-tooltip="'Delete'"><i class="ri-delete-bin-line"></i></button>
                                @endunless
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" wire:click="closeCategories">Done</button></div>
        </x-modal>
    @endif

    @if ($voiding)
        @include('livewire.shop.partials.void-modal', [
            'number' => $voiding->number,
            'effect' => 'The '.money($voiding->amount).' goes back into '.$voiding->account->name.'.',
            'payments' => [],
        ])
    @endif
</div>
