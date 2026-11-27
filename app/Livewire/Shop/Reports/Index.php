<?php

namespace App\Livewire\Shop\Reports;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Every report the user may open, grouped (reports.view, reports.financial, accounts.view, or a ledger's own permission). */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Reports')]
class Index extends Component
{
    /** Who sees the Reports page (and its menu item). */
    public const PERMISSIONS = ['reports.view', 'reports.financial', 'accounts.view'];

    public function mount(): void
    {
        abort_unless(Auth::guard('web')->user()->canAny(self::PERMISSIONS), 403);
    }

    /** @return array<string, list<array{title: string, text: string, icon: string, color: string, url: string}>> */
    private function groups(): array
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();
        $view = $user->can('reports.view');
        $financial = $user->can('reports.financial');

        $groups = [
            'Selling' => array_filter([
                $view ? ['title' => 'Sales summary', 'text' => 'Sales and returns by day, month or customer, with a chart.', 'icon' => 'ri-line-chart-line', 'color' => 'primary', 'url' => route('shop.reports.sales')] : null,
                $view ? ['title' => $financial ? 'Sales & profit by item' : 'Sales by item', 'text' => $financial ? 'What sold, by item or category, and what it earned at average cost.' : 'What sold, by item or category.', 'icon' => 'ri-book-open-line', 'color' => 'success', 'url' => route('shop.reports.items')] : null,
                $view ? ['title' => 'Payment methods', 'text' => 'How sales were paid: cash, card, bank transfer or on account.', 'icon' => 'ri-bank-card-line', 'color' => 'info', 'url' => route('shop.reports.payments')] : null,
                $user->canAny(['pos.access', 'sales.view-all']) ? ['title' => 'Sales history', 'text' => 'Every invoice, with filters by customer, cashier and date.', 'icon' => 'ri-file-list-3-line', 'color' => 'secondary', 'url' => route('shop.sales.index')] : null,
                $user->canAny(['pos.access', 'shifts.manage']) ? ['title' => 'Shifts', 'text' => 'Each shift’s cash count: expected, counted, over or short.', 'icon' => 'ri-safe-2-line', 'color' => 'secondary', 'url' => route('shop.shifts.index')] : null,
            ]),
            'Stock' => array_filter([
                $financial ? ['title' => 'Stock valuation', 'text' => 'What the stock is worth now, at average cost and at retail price.', 'icon' => 'ri-stack-line', 'color' => 'primary', 'url' => route('shop.reports.valuation')] : null,
                $view ? ['title' => 'Stock movement by item', 'text' => 'Opening stock, purchases, sales, returns, adjustments and closing stock.', 'icon' => 'ri-arrow-up-down-line', 'color' => 'success', 'url' => route('shop.reports.movement')] : null,
                $view ? ['title' => 'Low stock & reorder', 'text' => 'Items at or below their alert level, with recent sales and the last supplier.', 'icon' => 'ri-error-warning-line', 'color' => 'warning', 'url' => route('shop.reports.reorder')] : null,
                $user->can('products.view') ? ['title' => 'Stock history', 'text' => 'The stock ledger: every movement, item by item.', 'icon' => 'ri-history-line', 'color' => 'secondary', 'url' => route('shop.stock.movements')] : null,
            ]),
            'Money' => array_filter([
                $financial ? ['title' => 'Profit & loss', 'text' => 'Revenue, cost of goods, expenses and net profit for a period.', 'icon' => 'ri-funds-line', 'color' => 'success', 'url' => route('shop.reports.profit')] : null,
                $financial ? ['title' => 'Receivable aging', 'text' => 'What customers and schools owe, by how long it’s been unpaid.', 'icon' => 'ri-hand-coin-line', 'color' => 'warning', 'url' => route('shop.reports.aging', 'receivable')] : null,
                $financial ? ['title' => 'Payable aging', 'text' => 'What the shop owes suppliers, by how long it’s been unpaid.', 'icon' => 'ri-truck-line', 'color' => 'danger', 'url' => route('shop.reports.aging', 'payable')] : null,
                $user->can('accounts.view') ? ['title' => 'Cash & bank summary', 'text' => 'Each account’s opening balance, money in and out, and closing balance.', 'icon' => 'ri-wallet-3-line', 'color' => 'info', 'url' => route('shop.reports.cash')] : null,
            ]),
            'Ledgers' => array_filter([
                $user->can('customers.view') ? ['title' => 'Customer & school ledgers', 'text' => 'Open a customer or school for their account and a printable statement.', 'icon' => 'ri-user-3-line', 'color' => 'secondary', 'url' => route('shop.customers.index')] : null,
                $user->can('suppliers.manage') ? ['title' => 'Supplier ledgers', 'text' => 'Open a supplier for their account and a printable statement.', 'icon' => 'ri-truck-line', 'color' => 'secondary', 'url' => route('shop.suppliers.index')] : null,
                $user->can('accounts.view') ? ['title' => 'Cash & bank ledgers', 'text' => 'Every movement of each account, with running balances.', 'icon' => 'ri-bank-line', 'color' => 'secondary', 'url' => route('shop.accounts.index')] : null,
            ]),
        ];

        return array_filter(array_map('array_values', $groups));
    }

    public function render(): View
    {
        return view('livewire.shop.reports.index', ['groups' => $this->groups()]);
    }
}
