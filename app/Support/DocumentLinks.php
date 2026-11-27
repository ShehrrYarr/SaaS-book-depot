<?php

namespace App\Support;

use App\Models\Expense;
use App\Models\Payment;
use App\Models\PurchaseBill;
use App\Models\PurchaseReturn;
use App\Models\Quotation;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\SalesOrder;
use App\Models\Shift;
use App\Models\StockAdjustment;
use App\Models\Transfer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Where a ledger row's document can be opened, if the signed-in user may
 * open it. Ledgers, stock history and party accounts share it.
 */
final class DocumentLinks
{
    public static function url(?Model $document): ?string
    {
        $user = Auth::guard('web')->user();

        if (! $document || ! $user) {
            return null;
        }

        return match (true) {
            $document instanceof PurchaseBill => $user->can('suppliers.manage') ? route('shop.purchases.show', $document) : null,
            $document instanceof PurchaseReturn => $user->can('suppliers.manage') ? route('shop.purchase-returns.show', $document) : null,
            $document instanceof Payment => self::canSeePayment($document) ? route('shop.payments.show', $document) : null,
            $document instanceof Transfer => $user->can('accounts.view') ? route('shop.transfers.index', ['q' => $document->number]) : null,
            $document instanceof Expense => $user->can('accounts.view') ? route('shop.expenses.index', ['q' => $document->number]) : null,
            $document instanceof StockAdjustment => $user->can('stock.adjust') ? route('shop.adjustments.show', $document) : null,
            $document instanceof Sale => $document->isVisibleTo($user) ? route('shop.sales.show', $document) : null,
            $document instanceof SaleReturn => $document->isVisibleTo($user) ? route('shop.sale-returns.show', $document) : null,
            $document instanceof SalesOrder => $user->can('orders.manage') ? route('shop.orders.show', $document) : null,
            $document instanceof Quotation => $user->can('orders.manage') ? route('shop.quotations.show', $document) : null,
            $document instanceof Shift => ($user->id === $document->user_id || $user->can('shifts.manage')) ? route('shop.shifts.show', $document) : null,
            default => null,
        };
    }

    public static function canSeePayment(Payment $payment): bool
    {
        $user = Auth::guard('web')->user();

        return $payment->isSupplierPayment()
            ? (bool) $user?->can('suppliers.manage')
            : (bool) $user?->canAny(['customers.view', 'payments.receive', 'accounts.view']);
    }
}
