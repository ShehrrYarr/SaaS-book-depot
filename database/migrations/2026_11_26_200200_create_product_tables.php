<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * products         the item as customers know it ("School shirt", "Oxford English 5")
 * product_variants what stock is counted in: one per size/colour/… combination,
 *                  or a single variant for items without options
 * product_units    what is sold and scanned: the base unit (piece, sheet) plus
 *                  packs such as Dozen (12) or Ream (500), each with its own
 *                  barcode and Retail / Wholesale / School prices
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('grade_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('base_unit_id')->constrained('units')->restrictOnDelete();
            $table->string('name', 160);
            $table->string('subject', 60)->nullable();
            $table->string('edition', 40)->nullable();
            $table->string('isbn', 20)->nullable()->comment('Digits only (and a final X for ISBN-10)');
            $table->text('description')->nullable();
            $table->decimal('tax_rate', 5, 2)->nullable()->comment('GST %, null = no tax');
            $table->boolean('track_stock')->default(true);
            $table->json('options')->nullable()->comment('Option names such as ["Size", "Colour"]; null = no variants');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['shop_id', 'name']);
            $table->index(['shop_id', 'isbn']);
            $table->index(['shop_id', 'category_id']);
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('sku', 40);
            $table->string('option1', 60)->nullable();
            $table->string('option2', 60)->nullable();
            $table->string('option3', 60)->nullable();
            $table->decimal('cost_price', 14, 4)->nullable()->comment('Usual purchase cost per base unit');
            $table->decimal('avg_cost', 14, 4)->default(0)->comment('Weighted-average cost of the stock on hand');
            $table->decimal('low_stock_threshold', 12, 3)->nullable()->comment('Null = the shop default');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['shop_id', 'sku']);
            $table->index(['product_id', 'sort_order']);
        });

        Schema::create('product_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('variant_id')->constrained('product_variants')->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->decimal('factor', 12, 3)->default(1)->comment('Base units in one of this unit');
            $table->boolean('is_base')->default(false);
            $table->string('barcode', 40)->nullable();
            $table->decimal('retail_price', 12, 2);
            $table->decimal('wholesale_price', 12, 2)->nullable()->comment('Null = retail price');
            $table->decimal('school_price', 12, 2)->nullable()->comment('Null = retail price');
            $table->timestamps();

            $table->unique(['shop_id', 'barcode']);
            $table->unique(['variant_id', 'unit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_units');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('products');
    }
};
