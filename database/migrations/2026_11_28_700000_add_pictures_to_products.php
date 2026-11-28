<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pictures: one per product (its card at the till), and optionally one per
 * variant (the red pen, the blue register). Paths on the private "local"
 * disk; App\Services\Catalog\ProductImages writes them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('image_path')->nullable()->after('description');
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->string('image_path')->nullable()->after('option3')->comment('Null = the product’s picture');
        });
    }

    public function down(): void
    {
        Schema::table('product_variants', fn (Blueprint $table) => $table->dropColumn('image_path'));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('image_path'));
    }
};
