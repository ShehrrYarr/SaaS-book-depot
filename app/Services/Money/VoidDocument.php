<?php

namespace App\Services\Money;

use App\Models\AccountTransaction;
use App\Models\Expense;
use App\Models\PartyLedgerEntry;
use App\Models\Payment;
use App\Models\PurchaseBill;
use App\Models\PurchaseBillItem;
use App\Models\PurchaseReturn;
use App\Models\StockMovement;
use App\Models\Transfer;
use App\Services\Inventory\InsufficientStock;
use App\Services\Inventory\StockChange;
use App\Services\Inventory\StockService;
use App\Support\Audit;
use App\Support\Decimal;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Cancels a saved document (payment, transfer, expense, purchase bill or
 * return) without editing history: every stock, party and account row it
 * posted gets a reversing row dated today, and the document is stamped
 * voided with the reason. Payments made with a bill or return can be voided
 * along with it.
 */
final class VoidDocument
{
    public function __construct(
        private readonly StockService $stock,
        private readonly PartyLedger $parties,
        private readonly AccountLedger $accounts,
    ) {}

    /**
     * @throws DomainException when it can't be voided
     * @throws InsufficientStock when stock it added has already gone
     */
    public function handle(Payment|Transfer|Expense|PurchaseBill|PurchaseReturn $document, string $reason, bool $withPayments = false): void
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new DomainException('Give a reason for voiding.');
        }

        DB::transaction(function () use ($document, $reason, $withPayments) {
            $locked = $document->newQuery()->whereKey($document->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->isVoided()) {
                throw new DomainException("{$locked->number} is already void.");
            }

            if ($locked instanceof PurchaseBill) {
                $returns = $locked->returns()->notVoided()->pluck('number');
                if ($returns->isNotEmpty()) {
                    throw new DomainException("Void its returns first ({$returns->implode(', ')}).");
                }
            }

            $note = Str::limit("Void of {$locked->number}: {$reason}", 157);

            // What a return took off its bill can be returned again (bill items before stock, as when returning).
            if ($locked instanceof PurchaseReturn) {
                foreach ($locked->items()->whereNotNull('purchase_bill_item_id')->get() as $item) {
                    PurchaseBillItem::query()->whereKey($item->purchase_bill_item_id)->decrement('returned_quantity', $item->base_quantity);
                }
            }

            // Stock first, then parties, then accounts (the app-wide lock order).
            $movements = StockMovement::query()->where('reference_type', $locked->getMorphClass())
                ->where('reference_id', $locked->getKey())->orderBy('id')->get();
            if ($movements->isNotEmpty()) {
                $this->stock->apply($movements->map(fn (StockMovement $movement) => new StockChange(
                    variant: $movement->variant_id,
                    quantity: Decimal::negate($movement->quantity),
                    unitCost: $movement->unit_cost,
                    unitLabel: $movement->unit_label,
                    unitQuantity: $movement->unit_quantity !== null ? Decimal::negate($movement->unit_quantity) : null,
                    note: $note,
                    atCost: true,
                ))->all(), $movements->first()->type, $locked);
            }

            $this->reverseLedgers($locked, $note);

            $locked->forceFill(['voided_at' => now(), 'voided_by' => Auth::guard('web')->id(), 'void_reason' => Str::limit($reason, 250, '')])->save();
            $document->setRawAttributes($locked->getAttributes(), true);

            Audit::record(Str::snake(class_basename($locked)).'.voided', "Voided {$locked->number}: {$reason}", $locked, ['reason' => $reason]);

            if ($withPayments && ($locked instanceof PurchaseBill || $locked instanceof PurchaseReturn)) {
                foreach ($locked->payments()->notVoided()->get() as $payment) {
                    $this->handle($payment, "{$locked->number} was voided: {$reason}");
                }
            }
        });
    }

    private function reverseLedgers(Model $document, string $note): void
    {
        $byReference = fn (string $model) => $model::query()->where('reference_type', $document->getMorphClass())
            ->where('reference_id', $document->getKey())->where('is_reversal', false)->orderBy('id')->get();

        foreach ($byReference(PartyLedgerEntry::class) as $entry) {
            $this->parties->post($entry->party, Decimal::negate($entry->amount), $entry->type, today(), $document, $note, reversal: true);
        }

        foreach ($byReference(AccountTransaction::class) as $transaction) {
            $this->accounts->post($transaction->account_id, Decimal::negate($transaction->amount), $transaction->type, today(), $document, $note, reversal: true);
        }
    }
}
