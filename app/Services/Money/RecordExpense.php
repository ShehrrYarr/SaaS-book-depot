<?php

namespace App\Services\Money;

use App\Enums\AccountTransactionType;
use App\Models\Account;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Support\Audit;
use App\Support\Decimal;
use App\Support\DocumentNumbers;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Money spent on running the shop (rent, bills, wages…), paid from one account. */
final class RecordExpense
{
    public function __construct(private readonly AccountLedger $accounts) {}

    public function handle(ExpenseCategory $category, Account $account, string $amount, CarbonInterface $date, ?string $paidTo = null, ?string $note = null): Expense
    {
        $amount = Decimal::round($amount, 2);

        if (! Decimal::isPositive($amount)) {
            throw new InvalidArgumentException('Enter an amount more than zero.');
        }
        if (! $account->is_active) {
            throw new InvalidArgumentException("{$account->name} is inactive.");
        }
        if ($date->isAfter(today())) {
            throw new InvalidArgumentException('An expense can’t be dated in the future.');
        }

        return DB::transaction(function () use ($category, $account, $amount, $date, $paidTo, $note) {
            $expense = Expense::create([
                'number' => DocumentNumbers::next('expense'),
                'expense_category_id' => $category->id,
                'account_id' => $account->id,
                'expense_date' => $date->toDateString(),
                'amount' => $amount,
                'paid_to' => filled($paidTo) ? trim($paidTo) : null,
                'note' => filled($note) ? trim($note) : null,
                'user_id' => Auth::guard('web')->id(),
            ]);

            $this->accounts->post($account, Decimal::negate($amount), AccountTransactionType::Expense, $date, $expense,
                collect([$category->name, $expense->paid_to])->filter()->implode(' · '));

            Audit::record('expense.recorded', "{$expense->number}: ".money($amount)." for {$category->name} from {$account->name}", $expense, ['amount' => $amount]);

            return $expense;
        });
    }
}
