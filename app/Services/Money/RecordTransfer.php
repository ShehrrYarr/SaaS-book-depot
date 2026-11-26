<?php

namespace App\Services\Money;

use App\Enums\AccountTransactionType;
use App\Models\Account;
use App\Models\Transfer;
use App\Support\Audit;
use App\Support\Decimal;
use App\Support\DocumentNumbers;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Moves money between two of the shop's accounts: a cash deposit, a withdrawal, bank to bank. */
final class RecordTransfer
{
    public function __construct(private readonly AccountLedger $accounts) {}

    public function handle(Account $from, Account $to, string $amount, CarbonInterface $date, ?string $note = null): Transfer
    {
        $amount = Decimal::round($amount, 2);

        if ($from->is($to)) {
            throw new InvalidArgumentException('Choose two different accounts.');
        }
        if (! $from->is_active || ! $to->is_active) {
            throw new InvalidArgumentException('Both accounts must be active.');
        }
        if (! Decimal::isPositive($amount)) {
            throw new InvalidArgumentException('Enter an amount more than zero.');
        }
        if ($date->isAfter(today())) {
            throw new InvalidArgumentException('A transfer can’t be dated in the future.');
        }

        return DB::transaction(function () use ($from, $to, $amount, $date, $note) {
            $transfer = Transfer::create([
                'number' => DocumentNumbers::next('transfer'),
                'from_account_id' => $from->id,
                'to_account_id' => $to->id,
                'transfer_date' => $date->toDateString(),
                'amount' => $amount,
                'note' => filled($note) ? trim($note) : null,
                'user_id' => Auth::guard('web')->id(),
            ]);

            // Lower account id first, so two transfers at once can't deadlock.
            $postings = [
                [$from, Decimal::negate($amount), AccountTransactionType::TransferOut, "To {$to->name}"],
                [$to, $amount, AccountTransactionType::TransferIn, "From {$from->name}"],
            ];
            usort($postings, fn ($a, $b) => $a[0]->id <=> $b[0]->id);
            foreach ($postings as [$account, $signed, $type, $description]) {
                $this->accounts->post($account, $signed, $type, $date, $transfer, $description);
            }

            Audit::record('money.transferred', "{$transfer->number}: ".money($amount)." from {$from->name} to {$to->name}", $transfer, ['amount' => $amount]);

            return $transfer;
        });
    }
}
