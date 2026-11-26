<?php

namespace App\Enums;

/** What caused a row in a money account's ledger (account_transactions.type). */
enum AccountTransactionType: string
{
    case Opening = 'opening';
    case CustomerPayment = 'customer_payment';
    case CustomerRefund = 'customer_refund';
    case SupplierPayment = 'supplier_payment';
    case SupplierRefund = 'supplier_refund';
    case TransferIn = 'transfer_in';
    case TransferOut = 'transfer_out';
    case Expense = 'expense';
    case Sale = 'sale';
    case SaleRefund = 'sale_refund';

    public function label(): string
    {
        return match ($this) {
            self::Opening => 'Opening balance',
            self::CustomerPayment => 'Received from customer',
            self::CustomerRefund => 'Refunded to customer',
            self::SupplierPayment => 'Paid to supplier',
            self::SupplierRefund => 'Refund from supplier',
            self::TransferIn => 'Transfer in',
            self::TransferOut => 'Transfer out',
            self::Expense => 'Expense',
            self::Sale => 'Sale',
            self::SaleRefund => 'Sale refund',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Opening => 'bg-info-subtle text-info',
            self::CustomerPayment, self::SupplierRefund, self::Sale => 'bg-success-subtle text-success',
            self::CustomerRefund, self::SupplierPayment, self::SaleRefund => 'bg-warning-subtle text-warning',
            self::TransferIn, self::TransferOut => 'bg-secondary-subtle text-secondary',
            self::Expense => 'bg-danger-subtle text-danger',
        };
    }
}
