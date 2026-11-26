<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * stock_movements is the append-only stock ledger: every change of stock
 * (opening, adjustment, write-off, and later purchases and sales) is one
 * row, in base units. stock_levels caches the balance per location and can
 * be rebuilt from the ledger. Only App\Services\Inventory\StockService writes
 * either table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('location_id')->constrained()->cascadeOnDelete();
            $table->foreignId('variant_id')->constrained('product_variants')->cascadeOnDelete();
            $table->decimal('quantity', 14, 3)->default(0);
            $table->timestamps();

            $table->unique(['location_id', 'variant_id']);
            $table->index(['shop_id', 'variant_id']);
        });

        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->string('number', 30);
            $table->string('direction', 10)->comment('in | out');
            $table->string('reason', 30);
            $table->text('note')->nullable();
            $table->unsignedInteger('items_count')->default(0);
            $table->decimal('total_cost', 14, 2)->default(0)->comment('Value of the change at cost');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['shop_id', 'number']);
            $table->index(['shop_id', 'created_at']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->foreignId('variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->string('type', 20);
            $table->decimal('quantity', 14, 3)->comment('Signed, in base units');
            $table->decimal('balance_after', 14, 3)->comment('Stock at this location after the movement');
            $table->decimal('unit_cost', 14, 4)->default(0)->comment('Cost per base unit');
            $table->string('unit_label', 30)->nullable()->comment('Unit as entered, e.g. Dozen');
            $table->decimal('unit_quantity', 14, 3)->nullable()->comment('Quantity as entered, e.g. 2 (dozen)');
            $table->nullableMorphs('reference');
            $table->string('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['shop_id', 'variant_id', 'id']);
            $table->index(['shop_id', 'type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_adjustments');
        Schema::dropIfExists('stock_levels');
    }
};
