<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 4: selling.
 *
 *  - shifts: a cashier's till session, from the opening float to the cash count;
 *  - quotations and sales orders (school documents; an order is delivered in parts,
 *    each delivery becoming a sale);
 *  - sales (invoices) with their items and the money taken, customer returns
 *    with their items and refunds, and carts put on hold at the till.
 *
 * Quantities on items are in the unit sold (piece, dozen…) with the base-unit
 * quantity alongside. Money is decimal(14,2); costs per base unit decimal(14,4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamp('opened_at');
            $table->decimal('opening_float', 14, 2)->default(0);
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('expected_cash', 14, 2)->nullable();
            $table->decimal('counted_cash', 14, 2)->nullable();
            $table->decimal('difference', 14, 2)->nullable(); // counted − expected: positive = over, negative = short
            $table->string('closing_note', 500)->nullable();
            $table->timestamps();

            $table->unique(['shop_id', 'number']);
            $table->index(['shop_id', 'user_id', 'closed_at']);
        });

        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->string('number', 30);
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->date('quote_date');
            $table->date('valid_until')->nullable();
            $table->string('price_level', 20);
            $table->decimal('tax_rate', 5, 2)->nullable(); // one GST % for the whole document; null = each item's own
            $table->boolean('tax_inclusive')->default(false);
            $table->decimal('subtotal', 14, 2);
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('tax', 14, 2)->default(0);
            $table->decimal('total', 14, 2);
            $table->unsignedSmallInteger('items_count')->default(0);
            $table->string('status', 20)->default('open');
            $table->string('note', 1000)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['shop_id', 'number']);
            $table->index(['shop_id', 'status']);
        });

        Schema::create('quotation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->foreignId('product_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_name', 255);
            $table->string('unit_label', 60);
            $table->decimal('factor', 12, 3);
            $table->decimal('quantity', 12, 3);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('line_total', 14, 2); // after the discount, before tax added on top
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
        });

        Schema::create('sales_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->string('number', 30);
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('quotation_id')->nullable()->constrained()->nullOnDelete();
            $table->date('order_date');
            $table->date('delivery_date')->nullable();
            $table->string('price_level', 20);
            $table->decimal('tax_rate', 5, 2)->nullable();
            $table->boolean('tax_inclusive')->default(false);
            $table->decimal('subtotal', 14, 2);
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('tax', 14, 2)->default(0);
            $table->decimal('total', 14, 2);
            $table->unsignedSmallInteger('items_count')->default(0);
            $table->string('status', 20)->default('open'); // open, partial, completed, cancelled
            $table->string('note', 1000)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason', 255)->nullable();
            $table->timestamps();

            $table->unique(['shop_id', 'number']);
            $table->index(['shop_id', 'status']);
        });

        Schema::create('sales_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->foreignId('product_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_name', 255);
            $table->string('unit_label', 60);
            $table->decimal('factor', 12, 3);
            $table->decimal('quantity', 12, 3);
            $table->decimal('delivered_quantity', 12, 3)->default(0); // in the unit ordered
            $table->decimal('unit_price', 12, 2);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('line_total', 14, 2);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
        });

        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->string('number', 30);
            $table->uuid('client_uuid')->nullable(); // made by the till, so a retried checkout can't sell twice
            $table->foreignId('shift_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->foreignId('sales_order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('price_level', 20);
            $table->date('sale_date');
            $table->decimal('subtotal', 14, 2); // items after their own discounts
            $table->decimal('discount', 14, 2)->default(0); // on the whole bill
            $table->decimal('tax_rate', 5, 2)->nullable();
            $table->boolean('tax_inclusive')->default(false);
            $table->decimal('tax', 14, 2)->default(0);
            $table->decimal('total', 14, 2);
            $table->decimal('paid', 14, 2)->default(0); // money taken (after change)
            $table->decimal('exchange_credit', 14, 2)->default(0); // value of goods returned in an exchange
            $table->decimal('credit', 14, 2)->default(0); // put on the customer's account
            $table->decimal('tendered', 14, 2)->nullable(); // cash handed over
            $table->decimal('change_due', 14, 2)->default(0);
            $table->unsignedSmallInteger('items_count')->default(0);
            $table->string('note', 500)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason', 255)->nullable();
            $table->timestamps();

            $table->unique(['shop_id', 'number']);
            $table->unique(['shop_id', 'client_uuid']);
            $table->index(['shop_id', 'sale_date']);
            $table->index(['shop_id', 'customer_id']);
        });

        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->foreignId('product_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('class_set_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sales_order_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_name', 255);
            $table->string('unit_label', 60);
            $table->decimal('factor', 12, 3);
            $table->decimal('quantity', 12, 3);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('list_price', 12, 2); // the price at the customer's level, before any change at the till
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('line_total', 14, 2); // quantity × price − discount
            $table->decimal('discount_share', 14, 2)->default(0); // its part of the bill discount
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('net_amount', 14, 2); // revenue without tax, after every discount
            $table->decimal('base_quantity', 14, 3);
            $table->decimal('unit_cost', 14, 4)->default(0); // average cost per base unit when sold
            $table->decimal('returned_quantity', 14, 3)->default(0); // base units
            $table->unsignedSmallInteger('sort_order')->default(0);
        });

        Schema::create('sale_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained()->restrictOnDelete();
            $table->string('method', 10);
            $table->decimal('amount', 14, 2);
            $table->string('reference_no', 60)->nullable();
        });

        Schema::create('sale_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->string('number', 30);
            $table->uuid('client_uuid')->nullable();
            $table->foreignId('sale_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('shift_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->foreignId('exchange_sale_id')->nullable()->constrained('sales')->nullOnDelete();
            $table->date('return_date');
            $table->decimal('total', 14, 2);
            $table->decimal('tax', 14, 2)->default(0); // tax included in the total
            $table->decimal('refunded', 14, 2)->default(0); // money paid back
            $table->decimal('credited', 14, 2)->default(0); // taken off the customer's account
            $table->decimal('exchanged', 14, 2)->default(0); // put towards the exchange sale
            $table->unsignedSmallInteger('items_count')->default(0);
            $table->string('note', 500)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason', 255)->nullable();
            $table->timestamps();

            $table->unique(['shop_id', 'number']);
            $table->unique(['shop_id', 'client_uuid']);
            $table->index(['shop_id', 'return_date']);
        });

        Schema::create('sale_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_return_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sale_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->foreignId('product_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_name', 255);
            $table->string('unit_label', 60);
            $table->decimal('factor', 12, 3);
            $table->decimal('quantity', 12, 3);
            $table->decimal('unit_price', 12, 2); // refunded per unit, tax included
            $table->decimal('line_total', 14, 2);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('net_amount', 14, 2); // without tax (comes off revenue)
            $table->decimal('base_quantity', 14, 3);
            $table->decimal('unit_cost', 14, 4)->default(0); // per base unit: what it cost when sold
            $table->unsignedSmallInteger('sort_order')->default(0);
        });

        Schema::create('sale_return_refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_return_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained()->restrictOnDelete();
            $table->string('method', 10);
            $table->decimal('amount', 14, 2);
            $table->string('reference_no', 60)->nullable();
        });

        Schema::create('held_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('label', 80)->nullable();
            $table->json('cart');
            $table->unsignedSmallInteger('items_count')->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('held_sales');
        Schema::dropIfExists('sale_return_refunds');
        Schema::dropIfExists('sale_return_items');
        Schema::dropIfExists('sale_returns');
        Schema::dropIfExists('sale_payments');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('sales_order_items');
        Schema::dropIfExists('sales_orders');
        Schema::dropIfExists('quotation_items');
        Schema::dropIfExists('quotations');
        Schema::dropIfExists('shifts');
    }
};
