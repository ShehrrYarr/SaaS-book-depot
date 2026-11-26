<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Roles are per shop (Spatie "teams", keyed by shop_id). Adds a description,
 * a protected flag for the Shop Admin role, and the maximum discount a role
 * may give at the till.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->string('description')->nullable()->after('guard_name');
            $table->boolean('is_system')->default(false)->after('description');
            $table->decimal('max_discount_percent', 5, 2)->nullable()->after('is_system');

            $table->foreign('shop_id')->references('id')->on('shops')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->dropForeign(['shop_id']);
            $table->dropColumn(['description', 'is_system', 'max_discount_percent']);
        });
    }
};
