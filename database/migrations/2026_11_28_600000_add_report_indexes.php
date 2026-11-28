<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 6: indexes found with a volume test (about 120,000 invoices and
 * 250,000 stock movements in one shop). Each holds every column its query
 * reads, so MySQL answers from the index without touching the rows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            // Stock movement report: opening, closing and each kind of movement per item.
            $table->index(['shop_id', 'variant_id', 'created_at', 'type', 'quantity'], 'stock_movements_report_index');
            // Movements within a period (stock movement report, stock history dates, profit & loss).
            $table->index(['shop_id', 'created_at']);
        });

        Schema::table('account_transactions', function (Blueprint $table) {
            // Cash & bank summary: opening balance, money in and out per account.
            $table->index(['shop_id', 'account_id', 'entry_date', 'amount'], 'account_transactions_report_index');
            // Closing a shift: the cashier's Cash in Hand movements during it.
            $table->index(['account_id', 'user_id', 'created_at'], 'account_transactions_shift_index');
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropIndex('stock_movements_report_index');
            $table->dropIndex(['shop_id', 'created_at']);
        });

        Schema::table('account_transactions', function (Blueprint $table) {
            $table->dropIndex('account_transactions_report_index');
            $table->dropIndex('account_transactions_shift_index');
        });
    }
};
