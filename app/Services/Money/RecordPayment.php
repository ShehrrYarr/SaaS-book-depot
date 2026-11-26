<?php

namespace App\Services\Money;

use App\Enums\AccountTransactionType;
use App\Enums\PartyEntryType;
use App\Enums\PaymentMethod;
use App\Models\Account;
use App\Models\Contracts\Party;
use App\Models\Payment;
use App\Support\Audit;
use App\Support\Decimal;
use App\Support\DocumentNumbers;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Money received from or paid to a customer, school or supplier, as one
 * numbered document: RCT- when money comes in, PAY- when it goes out.
 *
 * The usual direction (a customer paying, the shop paying a supplier) lowers
 * the party's balance and may carry a settlement discount; the other way is
 * a refund and raises it.
 */
final class RecordPayment
{
    public function __construct(
        private readonly PartyLedger $parties,
        private readonly AccountLedger $accounts,
    ) {}

    /** @param  'in'|'out'  $direction */
    public function handle(
        Party&Model $party,
        string $direction,
        Account $account,
        PaymentMethod $method,
        string $amount,
        CarbonInterface $date,
        string $discount = '0',
        ?string $referenceNo = null,
        ?string $note = null,
        ?Model $document = null,
    ): Payment {
        $amount = Decimal::round($amount, 2);
        $discount = Decimal::round($discount === '' ? '0' : $discount, 2);
        $usual = $direction === $party->settlementDirection();

        if (! in_array($direction, [Payment::IN, Payment::OUT], true)) {
            throw new InvalidArgumentException('A payment goes in or out.');
        }
        if (! Decimal::isPositive($amount) && ! ($usual && Decimal::isPositive($discount))) {
            throw new InvalidArgumentException('Enter an amount more than zero.');
        }
        if (Decimal::isNegative($amount) || Decimal::isNegative($discount) || (! $usual && ! Decimal::isZero($discount))) {
            throw new InvalidArgumentException('A discount only goes with a normal payment, and amounts can’t be negative.');
        }
        if (! $account->is_active || ! in_array($method, $account->methods(), true)) {
            throw new InvalidArgumentException("{$account->name} can’t take {$method->label()} payments.");
        }
        if ($date->isAfter(today())) {
            throw new InvalidArgumentException('A payment can’t be dated in the future.');
        }

        return DB::transaction(function () use ($party, $direction, $account, $method, $amount, $discount, $date, $referenceNo, $note, $document, $usual) {
            $payment = Payment::create([
                'number' => DocumentNumbers::next($direction === Payment::IN ? 'receipt' : 'payment'),
                'direction' => $direction,
                'party_type' => $party->getMorphClass(),
                'party_id' => $party->getKey(),
                'account_id' => $account->id,
                'method' => $method,
                'payment_date' => $date->toDateString(),
                'amount' => $amount,
                'discount' => $discount,
                'reference_no' => filled($referenceNo) ? trim($referenceNo) : null,
                'note' => filled($note) ? trim($note) : null,
                'document_type' => $document?->getMorphClass(),
                'document_id' => $document?->getKey(),
                'user_id' => Auth::guard('web')->id(),
            ]);

            $documentNumber = $document?->getAttribute('number');
            $partyDescription = collect([$account->name, $method === PaymentMethod::Cash ? null : $method->label(), $payment->reference_no, $documentNumber ? "for {$documentNumber}" : null])
                ->filter()->implode(' · ');

            // Party first, then the account (the app-wide lock order).
            $this->parties->post($party, $usual ? Decimal::negate($amount) : $amount, $usual ? PartyEntryType::Payment : PartyEntryType::Refund, $date, $payment, $partyDescription);
            $this->parties->post($party, Decimal::negate($discount), PartyEntryType::Discount, $date, $payment, 'Settlement discount');

            $this->accounts->post(
                $account,
                $direction === Payment::IN ? $amount : Decimal::negate($amount),
                match (true) {
                    $party->isSupplier() && $usual => AccountTransactionType::SupplierPayment,
                    $party->isSupplier() => AccountTransactionType::SupplierRefund,
                    $usual => AccountTransactionType::CustomerPayment,
                    default => AccountTransactionType::CustomerRefund,
                },
                $date,
                $payment,
                $party->name,
            );

            Audit::record(
                match (true) {
                    $party->isSupplier() && $usual => 'payment.made',
                    $party->isSupplier() => 'refund.received',
                    $usual => 'payment.received',
                    default => 'refund.paid',
                },
                "{$payment->number}: ".money($amount).($usual ? ($direction === Payment::IN ? ' from ' : ' to ') : ($direction === Payment::IN ? ' refunded by ' : ' refunded to '))
                    ."{$party->name} ({$account->name})".(Decimal::isPositive($discount) ? ', discount '.money($discount) : ''),
                $payment,
                ['amount' => $amount, 'discount' => $discount, 'account_id' => $account->id],
            );

            return $payment;
        });
    }
}
