<?php

namespace App\Services\Money;

use App\Enums\AccountType;
use App\Models\Account;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;

/**
 * Adds or edits a bank account, or edits Cash in Hand (only its opening
 * balance and notes: it can't be renamed, switched off or deleted).
 */
final class SaveAccount
{
    public function __construct(private readonly OpeningBalance $openingBalance) {}

    /**
     * @param  array{name?: string, bank_name?: ?string, account_title?: ?string, account_number?: ?string,
     *     card_machine?: ?string, notes?: ?string, is_active?: bool, opening_balance?: ?string}  $data
     */
    public function handle(?Account $account, array $data): Account
    {
        return DB::transaction(function () use ($account, $data) {
            $text = fn (string $key) => filled($data[$key] ?? null) ? trim((string) $data[$key]) : null;

            if ($account?->is_system) {
                $values = ['notes' => $text('notes')];
            } else {
                $values = [
                    'type' => AccountType::Bank,
                    'name' => trim($data['name']),
                    'bank_name' => $text('bank_name'),
                    'account_title' => $text('account_title'),
                    'account_number' => $text('account_number'),
                    'card_machine' => $text('card_machine'),
                    'notes' => $text('notes'),
                    'is_active' => (bool) ($data['is_active'] ?? true),
                ];
            }

            $creating = $account === null;
            if ($creating) {
                $account = Account::create($values + ['sort_order' => (int) Account::query()->max('sort_order') + 1]);
            } else {
                $account->update($values);
            }

            if (array_key_exists('opening_balance', $data)) {
                $this->openingBalance->set($account, $data['opening_balance']);
            }

            Audit::record('account.'.($creating ? 'created' : 'updated'), ($creating ? 'Added' : 'Updated')." account {$account->name}", $account);

            return $account;
        });
    }
}
